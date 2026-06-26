<?php

namespace Tests\Feature\Tenancy;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantDomain;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\ResolveTenant;
use App\Services\Tenant\TenantModuleEntitlement;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantStorageManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class TenantBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_host_resolves_only_its_active_tenant(): void
    {
        $tenant = $this->tenant('alpha');
        $this->domain($tenant, 'alpha.example.test');

        $response = $this->throughTenantBoundary('alpha.example.test');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($tenant->getKey(), json_decode($response->getContent(), true)['tenant_id']);
        $this->assertDenied(404, fn () => $this->throughTenantBoundary('unknown.example.test'));
    }

    public function test_unverified_domain_and_suspended_tenant_are_denied(): void
    {
        $tenant = $this->tenant('alpha');
        $this->domain($tenant, 'unverified.example.test', false);

        $this->assertDenied(404, fn () => $this->throughTenantBoundary('unverified.example.test'));

        $tenant->update(['status' => 'suspended']);
        $this->domain($tenant, 'suspended.example.test');

        $this->assertDenied(404, fn () => $this->throughTenantBoundary('suspended.example.test'));
    }

    public function test_module_access_is_fail_closed_and_scoped_to_tenant(): void
    {
        $alpha = $this->tenant('alpha');
        $beta = $this->tenant('beta');
        $this->domain($alpha, 'alpha.example.test');
        $this->domain($beta, 'beta.example.test');

        $hris = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);

        $alphaHris = TenantModule::query()->create([
            'tenant_id' => $alpha->getKey(),
            'module_id' => $hris->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $alphaHris->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $alphaHris->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $this->assertSame(200, $this->throughTenantBoundary('alpha.example.test', 'hris')->getStatusCode());

        $this->assertDenied(403, fn () => $this->throughTenantBoundary('beta.example.test', 'hris'));

        $crm = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
        ]);
        TenantModule::query()->create([
            'tenant_id' => $alpha->getKey(),
            'module_id' => $crm->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        $this->assertDenied(503, fn () => $this->throughTenantBoundary('alpha.example.test', 'crm'));

        $alphaHris->update([
            'is_enabled' => false,
            'disabled_at' => now(),
        ]);
        $this->assertDenied(403, fn () => $this->throughTenantBoundary('alpha.example.test', 'hris'));

        $alphaHris->update([
            'is_enabled' => true,
            'enabled_at' => now(),
            'disabled_at' => null,
        ]);
        $hris->update(['is_available' => false]);

        $this->assertDenied(403, fn () => $this->throughTenantBoundary('alpha.example.test', 'hris'));
    }

    public function test_tenant_module_entitlement_matches_runtime_access_rules(): void
    {
        $tenant = $this->tenant('alpha');
        $available = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);
        $unready = Module::query()->create(['key' => 'crm', 'name' => 'CRM', 'is_available' => true]);
        $expired = Module::query()->create(['key' => 'expired', 'name' => 'Expired', 'is_available' => true]);
        $platformOff = Module::query()->create(['key' => 'off', 'name' => 'Off', 'is_available' => false]);

        $granted = TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $available->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $granted->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $granted->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);
        $unreadyAssignment = TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $unready->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $expired->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
            'expires_at' => now()->subMinute(),
        ]);
        TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $platformOff->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);

        $matches = TenantModule::query()
            ->forTenant($tenant)
            ->forAvailableModule($available)
            ->granted()
            ->pluck('id');

        $this->assertTrue($matches->contains($granted->getKey()));
        $this->assertEqualsCanonicalizing(
            [$granted->getKey(), $unreadyAssignment->getKey()],
            TenantModule::query()
                ->forTenant($tenant)
                ->granted()
                ->whereHas('module', fn ($query) => $query->where('is_available', true))
                ->pluck('id')
                ->all(),
        );
        $this->assertSame(
            [$granted->getKey()],
            app(TenantModuleEntitlement::class)->readyAssignmentsForTenant($tenant)->pluck('id')->all(),
        );
    }

    public function test_tenant_database_secrets_are_encrypted_at_rest(): void
    {
        $tenant = $this->tenant('alpha');
        $module = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);
        $assignment = TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
            'is_enabled' => true,
        ]);

        $connection = TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'tenant_alpha_hris',
            'username' => 'tenant_alpha',
            'password' => 'super-secret-password',
        ]);

        $raw = DB::table('tenant_module_databases')->where('id', $connection->getKey())->first();

        $this->assertNotSame('super-secret-password', $raw->password);
        $this->assertNotSame('tenant_alpha_hris', $raw->database);
        $this->assertSame('super-secret-password', $connection->fresh()->password);
    }

    public function test_each_tenant_module_uses_an_isolated_storage_root(): void
    {
        $root = storage_path('framework/testing/tenant-storage');
        config(['tenancy.local_storage_root' => $root]);
        File::deleteDirectory($root);

        $dms = Module::query()->create([
            'key' => 'dms',
            'name' => 'DMS',
            'is_available' => true,
        ]);
        $hris = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);
        $alpha = $this->tenant('alpha');
        $beta = $this->tenant('beta');
        $alphaDms = $this->enabledModule($alpha, $dms);
        $alphaHris = $this->enabledModule($alpha, $hris);
        $betaDms = $this->enabledModule($beta, $dms);

        foreach ([$alphaDms, $alphaHris, $betaDms] as $assignment) {
            TenantModuleStorage::query()->create([
                'tenant_module_id' => $assignment->getKey(),
                'driver' => 'local',
                'status' => 'ready',
                'provisioned_at' => now(),
            ]);
        }

        try {
            $this->writeTenantFile($alpha, 'dms', 'alpha-private');
            $this->writeTenantFile($alpha, 'hris', 'alpha-hris-private');
            $this->writeTenantFile($beta, 'dms', 'beta-private');

            $this->assertSame('alpha-private', File::get("{$root}/{$alpha->getKey()}/dms/proof.txt"));
            $this->assertSame('alpha-hris-private', File::get("{$root}/{$alpha->getKey()}/hris/proof.txt"));
            $this->assertSame('beta-private', File::get("{$root}/{$beta->getKey()}/dms/proof.txt"));
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_tenant_storage_manager_rejects_expired_module_access(): void
    {
        $tenant = $this->tenant('alpha');
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'DMS',
            'is_available' => true,
        ]);
        $assignment = TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
            'is_enabled' => true,
            'enabled_at' => now()->subDay(),
            'expires_at' => now()->subMinute(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $context = app(TenantContext::class);
        $context->set($tenant);

        try {
            $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
            app(TenantStorageManager::class)->disk('dms');
        } finally {
            app(TenantStorageManager::class)->forget();
            $context->forget();
        }
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function domain(Tenant $tenant, string $host, bool $verified = true): TenantDomain
    {
        return TenantDomain::query()->create([
            'tenant_id' => $tenant->getKey(),
            'host' => $host,
            'is_primary' => true,
            'verified_at' => $verified ? now() : null,
        ]);
    }

    private function enabledModule(Tenant $tenant, Module $module): TenantModule
    {
        return TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
    }

    private function writeTenantFile(Tenant $tenant, string $module, string $contents): void
    {
        $context = app(TenantContext::class);
        $context->set($tenant);
        $manager = app(TenantStorageManager::class);

        try {
            $manager->disk($module)->put('proof.txt', $contents);
        } finally {
            $manager->forget();
            $context->forget();
        }
    }

    private function throughTenantBoundary(string $host, ?string $module = null): Response
    {
        $request = Request::create("https://{$host}/workspace", 'GET');

        return app(ResolveTenant::class)->handle($request, function (Request $request) use ($module): Response {
            if ($module !== null) {
                return app(EnsureModuleEnabled::class)->handle(
                    $request,
                    fn (): Response => response('allowed'),
                    $module,
                );
            }

            return response()->json([
                'tenant_id' => app(TenantContext::class)->tenant()->getKey(),
            ]);
        });
    }

    private function assertDenied(int $status, callable $callback): void
    {
        try {
            $response = $callback();

            if ($response instanceof Response) {
                $this->assertSame($status, $response->getStatusCode());

                return;
            }

            $this->fail("Expected HTTP {$status} response.");
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }
}
