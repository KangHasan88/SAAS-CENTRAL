<?php

namespace Tests\Feature\Tenancy;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantDomain;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleDatabase;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('tenant')->get('/_test/tenant', function (TenantContext $context) {
            return response()->json(['tenant_id' => $context->tenant()->getKey()]);
        });

        Route::middleware(['tenant', 'module:hris'])->get('/_test/hris', fn () => response('allowed'));
    }

    public function test_verified_host_resolves_only_its_active_tenant(): void
    {
        $tenant = $this->tenant('alpha');
        $this->domain($tenant, 'alpha.example.test');

        $this->withServerVariables(['HTTP_HOST' => 'alpha.example.test'])
            ->get('/_test/tenant')
            ->assertOk()
            ->assertJson(['tenant_id' => $tenant->getKey()]);

        $this->withServerVariables(['HTTP_HOST' => 'unknown.example.test'])
            ->get('/_test/tenant')
            ->assertNotFound();
    }

    public function test_unverified_domain_and_suspended_tenant_are_denied(): void
    {
        $tenant = $this->tenant('alpha');
        $this->domain($tenant, 'unverified.example.test', false);

        $this->withServerVariables(['HTTP_HOST' => 'unverified.example.test'])
            ->get('/_test/tenant')
            ->assertNotFound();

        $tenant->update(['status' => 'suspended']);
        $this->domain($tenant, 'suspended.example.test');

        $this->withServerVariables(['HTTP_HOST' => 'suspended.example.test'])
            ->get('/_test/tenant')
            ->assertNotFound();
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

        TenantModule::query()->create([
            'tenant_id' => $alpha->getKey(),
            'module_id' => $hris->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);

        $this->withServerVariables(['HTTP_HOST' => 'alpha.example.test'])
            ->get('/_test/hris')
            ->assertOk();

        $this->withServerVariables(['HTTP_HOST' => 'beta.example.test'])
            ->get('/_test/hris')
            ->assertForbidden();

        $hris->update(['is_available' => false]);

        $this->withServerVariables(['HTTP_HOST' => 'alpha.example.test'])
            ->get('/_test/hris')
            ->assertForbidden();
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
}
