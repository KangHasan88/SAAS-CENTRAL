<?php

namespace App\Services\Central;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ProductionReadinessChecklist
{
    public function __construct(private readonly RemoteModuleSecrets $remoteSecrets) {}

    public function checks(): Collection
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $appUrlHost = strtolower((string) parse_url($appUrl, PHP_URL_HOST));
        $baseDomain = strtolower(trim((string) config('tenancy.base_domain'), '. '));
        $database = (string) config('database.default');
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
            $this->item('Secure session cookie', (bool) config('session.secure'), 'SESSION_SECURE_COOKIE=true', 'Session'),
            $this->item('HttpOnly session cookie', (bool) config('session.http_only'), 'SESSION_HTTP_ONLY=true', 'Session'),
            $this->item('Safe SameSite policy', in_array(config('session.same_site'), ['lax', 'strict'], true), 'SESSION_SAME_SITE=lax or strict', 'Session'),
            $this->item('Trusted proxies explicit', $this->trustedProxiesSafe((string) env('TRUSTED_PROXIES', '')), 'Set TRUSTED_PROXIES to exact IP/CIDR values only, never *', 'Network'),
            $this->item('Persistent session store', ! in_array(config('session.driver'), ['array', 'cookie'], true), 'Use database or Redis sessions', 'Session'),
            $this->item('Central database is not SQLite', $database !== 'sqlite', 'Use MySQL or PostgreSQL for Central', 'Database'),
            $this->item('Central database user scoped', $this->centralDatabaseUserScoped($database), 'Use a least-privilege DB user that can only access the Central schema', 'Database'),
            $this->item('Tenant SQLite disabled', ! (bool) config('tenancy.allow_sqlite_tenant_databases'), 'TENANT_SQLITE_DATABASES=false', 'Tenant isolation'),
            $this->item('Durable queue configured', ! in_array(config('queue.default'), ['sync', 'null'], true), 'Use database or Redis queue', 'Worker'),
            $this->item('Shared cache configured', ! in_array(config('cache.default'), ['array', 'null'], true), 'Use database or Redis cache', 'Worker'),
            $this->item('Application key configured', filled(config('app.key')), 'Generate and protect APP_KEY', 'Secrets'),
            $this->item('Dedicated remote secrets', $this->remoteSecrets->productionReady(), 'Set different 32+ character launch and provision secrets', 'Secrets'),
            $this->item('Remote launch TTL', $launchTtl >= 30 && $launchTtl <= 300, 'Use a launch TTL between 30 and 300 seconds', 'Remote modules'),
            $this->item('Remote provisioning TTL', $provisionTtl >= 60 && $provisionTtl <= 900, 'Use a provisioning TTL between 60 and 900 seconds', 'Remote modules'),
            $this->item('Central administrators use MFA', $centralMfaReady, 'Enroll MFA for every active Central administrator', 'Identity'),
            $this->item('Notification retention command available', $this->commandAvailable('saas:notification-retention'), 'Keep notification retention command registered and run it in dry-run during maintenance', 'Operations'),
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

    private function validDomain(string $domain): bool
    {
        return $domain !== ''
            && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            && str_contains($domain, '.');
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

    private function commandAvailable(string $command): bool
    {
        try {
            return array_key_exists($command, Artisan::all());
        } catch (Throwable) {
            return false;
        }
    }
}
