<?php

namespace App\Services\Central;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ProductionReadinessChecklist
{
    public function __construct(
        private readonly RemoteModuleSecrets $remoteSecrets,
        private readonly CentralSettings $settings,
    ) {}

    public function checks(): Collection
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $appUrlHost = strtolower((string) parse_url($appUrl, PHP_URL_HOST));
        $baseDomain = strtolower(trim((string) config('tenancy.base_domain'), '. '));
        $platformSettings = $this->platformSettings();
        $settingsBaseDomain = strtolower(trim((string) ($platformSettings['base_domain'] ?? ''), '. '));
        $tenantDomainPattern = strtolower(trim((string) ($platformSettings['tenant_domain_pattern'] ?? ''), '. '));
        $database = (string) config('database.default');
        $tenantStorageRoot = (string) config('tenancy.local_storage_root');
        $attachmentMaxKb = (int) config('tenancy.attachments.max_kb');
        $attachmentMimeTypes = (array) config('tenancy.attachments.allowed_mime_types', []);
        $launchTtl = (int) config('modules.remote_launch_ttl_seconds');
        $provisionTtl = (int) config('modules.remote_provision_ttl_seconds');
        $centralMfaReady = Schema::hasColumn('users', 'central_mfa_confirmed_at')
            && ! User::query()
                ->where('is_central_admin', true)
                ->where('status', 'active')
                ->whereNull('central_mfa_confirmed_at')
                ->exists();

        return collect([
            $this->item('Production environment', config('app.env') === 'production', 'APP_ENV=production', 'Application'),
            $this->item('Debug disabled', ! (bool) config('app.debug'), 'APP_DEBUG=false', 'Application'),
            $this->item('Application URL uses HTTPS', Str::startsWith($appUrl, 'https://'), 'APP_URL=https://saas.kurmigo.id', 'Domain & TLS'),
            $this->item('Base domain configured', $this->validDomain($baseDomain), 'SAAS_BASE_DOMAIN=saas.kurmigo.id', 'Domain & TLS'),
            $this->item('Application URL matches base domain', $appUrlHost === $baseDomain, 'APP_URL must use the same host as SAAS_BASE_DOMAIN', 'Domain & TLS'),
            $this->item('Settings base domain configured', $this->validDomain($settingsBaseDomain), 'Isi Settings > Platform domain dengan base domain SaaS', 'Domain & TLS'),
            $this->item('Tenant domain pattern valid', $this->validTenantPattern($tenantDomainPattern, $settingsBaseDomain), 'Gunakan pattern seperti {tenant}.saas.kurmigo.id', 'Domain & TLS'),
            $this->item('Runtime domain aligned with Settings', $baseDomain !== '' && $baseDomain === $settingsBaseDomain, 'Samakan SAAS_BASE_DOMAIN dengan Settings base domain sebelum go-live', 'Domain & TLS'),
            $this->item('Secure session cookie', (bool) config('session.secure'), 'SESSION_SECURE_COOKIE=true', 'Session'),
            $this->item('HttpOnly session cookie', (bool) config('session.http_only'), 'SESSION_HTTP_ONLY=true', 'Session'),
            $this->item('Safe SameSite policy', in_array(config('session.same_site'), ['lax', 'strict'], true), 'SESSION_SAME_SITE=lax or strict', 'Session'),
            $this->item('Trusted proxies explicit', $this->trustedProxiesSafe((string) env('TRUSTED_PROXIES', '')), 'Set TRUSTED_PROXIES to exact IP/CIDR values only, never *', 'Network'),
            $this->item('Persistent session store', ! in_array(config('session.driver'), ['array', 'cookie'], true), 'Use database or Redis sessions', 'Session'),
            $this->item('Central database is not SQLite', $database !== 'sqlite', 'Use MySQL or PostgreSQL for Central', 'Database'),
            $this->item('Central database user scoped', $this->centralDatabaseUserScoped($database), 'Use a least-privilege DB user that can only access the Central schema', 'Database'),
            $this->item('Tenant SQLite disabled', ! (bool) config('tenancy.allow_sqlite_tenant_databases'), 'TENANT_SQLITE_DATABASES=false', 'Tenant isolation'),
            $this->item('Tenant storage root isolated', $this->tenantStorageRootIsolated($tenantStorageRoot), 'Set TENANT_STORAGE_ROOT to a dedicated tenants directory outside public web root', 'Tenant isolation'),
            $this->item('Attachment upload policy restricted', $this->attachmentPolicyRestricted($attachmentMaxKb, $attachmentMimeTypes), 'Limit attachment size and MIME types to business documents/images only', 'Tenant isolation'),
            $this->item('Durable queue configured', ! in_array(config('queue.default'), ['sync', 'null'], true), 'Use database or Redis queue', 'Worker'),
            $this->item('Shared cache configured', ! in_array(config('cache.default'), ['array', 'null'], true), 'Use database or Redis cache', 'Worker'),
            $this->item('Application key configured', filled(config('app.key')), 'Generate and protect APP_KEY', 'Secrets'),
            $this->item('Dedicated remote secrets', $this->remoteSecrets->productionReady(), 'Set different 32+ character launch and provision secrets', 'Secrets'),
            $this->item('Remote launch TTL', $launchTtl >= 30 && $launchTtl <= 300, 'Use a launch TTL between 30 and 300 seconds', 'Remote modules'),
            $this->item('Remote provisioning TTL', $provisionTtl >= 60 && $provisionTtl <= 900, 'Use a provisioning TTL between 60 and 900 seconds', 'Remote modules'),
            $this->item('Remote service endpoints throttled', $this->remoteServiceEndpointsThrottled(), 'Keep launch verify, provisioning callback, and health callback under route throttle middleware', 'Remote modules'),
            $this->item('CSRF exception scoped to service endpoints', $this->csrfExceptionsScoped(), 'Only exclude signed remote service endpoints from CSRF validation', 'Remote modules'),
            $this->item('Audit redaction active', $this->auditRedactionActive(), 'Keep sensitive keys out of audit old/new value snapshots', 'Audit'),
            $this->item('Central administrators use MFA', $centralMfaReady, 'Enroll MFA for every active Central administrator', 'Identity'),
            $this->item('Audit retention command available', $this->commandAvailable('saas:audit-retention'), 'Schedule audit retention with explicit confirmation during maintenance', 'Operations'),
            $this->item('Notification retention command available', $this->commandAvailable('saas:notification-retention'), 'Keep notification retention command registered and run it in dry-run during maintenance', 'Operations'),
            $this->item('Central backup command available', $this->commandAvailable('saas:central-backup'), 'Schedule central database backup before go-live and before risky maintenance', 'Operations'),
        ]);
    }

    public function summary(): array
    {
        $checks = $this->checks();
        $blocked = $checks->where('ready', false)->count();

        return [
            'total' => $checks->count(),
            'ready' => $checks->count() - $blocked,
            'blocked' => $blocked,
        ];
    }

    private function item(string $label, bool $ready, string $action, string $group): array
    {
        return compact('label', 'ready', 'action', 'group');
    }

    private function platformSettings(): array
    {
        try {
            return $this->settings->platform();
        } catch (Throwable) {
            return (array) config('billing.platform', []);
        }
    }

    private function validDomain(string $domain): bool
    {
        return $domain !== ''
            && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            && str_contains($domain, '.');
    }

    private function validTenantPattern(string $pattern, string $baseDomain): bool
    {
        if ($pattern === '' || $baseDomain === '' || ! str_contains($pattern, '{tenant}')) {
            return false;
        }

        $previewHost = str_replace('{tenant}', 'demo', $pattern);

        return $this->validDomain($previewHost)
            && str_ends_with($previewHost, $baseDomain);
    }

    private function centralDatabaseUserScoped(string $connectionName): bool
    {
        try {
            $connection = DB::connection($connectionName);
            $driver = $connection->getDriverName();

            if (! in_array($driver, ['mysql', 'mariadb'], true)) {
                return true;
            }

            $currentDatabase = (string) $connection->getDatabaseName();
            $visibleSchemas = collect($connection->select('show databases'))
                ->map(function (object $row): string {
                    $values = array_values((array) $row);

                    return (string) ($values[0] ?? '');
                });

            return $visibleSchemas
                ->reject(fn (string $schema): bool => in_array($schema, [
                    $currentDatabase,
                    'information_schema',
                    'mysql',
                    'performance_schema',
                    'sys',
                ], true))
                ->isEmpty();
        } catch (Throwable) {
            return false;
        }
    }

    private function trustedProxiesSafe(string $rawValue): bool
    {
        $value = trim($rawValue);

        if ($value === '') {
            return true;
        }

        return collect(explode(',', $value))
            ->map(fn (string $proxy): string => trim($proxy))
            ->filter()
            ->every(function (string $proxy): bool {
                if ($proxy === '*' || str_contains($proxy, '*')) {
                    return false;
                }

                [$address, $prefix] = array_pad(explode('/', $proxy, 2), 2, null);

                if (filter_var($address, FILTER_VALIDATE_IP) === false) {
                    return false;
                }

                if ($prefix === null) {
                    return true;
                }

                if (! ctype_digit($prefix)) {
                    return false;
                }

                $maxPrefix = str_contains($address, ':') ? 128 : 32;
                $prefixNumber = (int) $prefix;

                return $prefixNumber >= 0 && $prefixNumber <= $maxPrefix;
            });
    }

    private function tenantStorageRootIsolated(string $root): bool
    {
        $normalizedRoot = str_replace('\\', '/', trim($root));
        $publicRoot = str_replace('\\', '/', public_path());

        return $normalizedRoot !== ''
            && str_contains($normalizedRoot, '/tenants')
            && ! str_starts_with($normalizedRoot, $publicRoot);
    }

    private function attachmentPolicyRestricted(int $maxKb, array $mimeTypes): bool
    {
        $blockedFragments = ['php', 'html', 'javascript', 'x-msdownload', 'octet-stream'];

        return $maxKb > 0
            && $maxKb <= 10240
            && $mimeTypes !== []
            && collect($mimeTypes)
                ->map(fn (mixed $mime): string => strtolower((string) $mime))
                ->every(fn (string $mime): bool => $mime !== '' && ! Str::contains($mime, $blockedFragments));
    }

    private function remoteServiceEndpointsThrottled(): bool
    {
        return $this->routeHasMiddleware('module-launch.verify', 'throttle:60,1')
            && $this->routeHasMiddleware('module-provisioning.callback', 'throttle:60,1')
            && $this->routeHasMiddleware('module-health.callback', 'throttle:120,1');
    }

    private function routeHasMiddleware(string $routeName, string $middleware): bool
    {
        $route = Route::getRoutes()->getByName($routeName);

        return $route !== null && in_array($middleware, $route->gatherMiddleware(), true);
    }

    private function csrfExceptionsScoped(): bool
    {
        $bootstrap = @file_get_contents(base_path('bootstrap/app.php')) ?: '';
        $required = [
            "'module-launch/verify'",
            "'module-provisioning/callback'",
            "'module-health/callback'",
        ];

        return Str::contains($bootstrap, '$middleware->validateCsrfTokens(except:')
            && collect($required)->every(fn (string $endpoint): bool => str_contains($bootstrap, $endpoint));
    }

    private function auditRedactionActive(): bool
    {
        $source = @file_get_contents(app_path('Services/Central/AuditLogger.php')) ?: '';

        return Str::contains($source, ['SENSITIVE_KEYS', 'password', 'secret', 'signature', 'remote_database_ref']);
    }

    private function commandAvailable(string $command): bool
    {
        try {
            return array_key_exists($command, Artisan::all());
        } catch (Throwable) {
            return false;
        }
    }
}
