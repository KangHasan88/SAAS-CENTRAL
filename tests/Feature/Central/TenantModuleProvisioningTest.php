<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\User;
use App\Tenancy\TenantDatabaseConfigurator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TenantModuleProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_provision_local_database_and_storage_before_enabling_module(): void
    {
        $databaseRoot = database_path('testing-tenants');
        $storageRoot = storage_path('framework/testing/provisioned-tenants');
        config([
            'tenancy.local_database_root' => $databaseRoot,
            'tenancy.local_storage_root' => $storageRoot,
            'tenancy.allow_sqlite_tenant_databases' => true,
        ]);
        File::deleteDirectory($databaseRoot);
        File::deleteDirectory($storageRoot);

        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create([
            'name' => 'Alpha',
            'slug' => 'alpha',
            'status' => 'pending',
        ]);
        $tenant->domains()->create([
            'host' => 'alpha.example.test',
            'is_primary' => true,
            'verified_at' => now(),
        ]);
        $module = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);

        try {
            $this->actingAs($admin)
                ->post(route('central.tenants.modules.provision', [$tenant, $module]))
                ->assertRedirect();

            $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();
            $databasePath = TenantDatabaseConfigurator::sqlitePath($tenant->getKey(), 'hris');

            $this->assertFileExists($databasePath);
            $this->assertDirectoryExists("{$storageRoot}/{$tenant->getKey()}/hris");
            $this->assertSame('sqlite', $assignment->databaseConnection()->firstOrFail()->driver);
            $this->assertTrue($assignment->storage()->firstOrFail()->isReady());
            $this->assertDatabaseHas('tenant_module_provisioning_operations', [
                'tenant_module_id' => $assignment->getKey(),
                'status' => 'succeeded',
                'initiated_by_user_id' => $admin->getKey(),
            ]);

            $this->actingAs($admin)
                ->put(route('central.tenants.modules.update', [$tenant, $module]), ['enabled' => true])
                ->assertRedirect();

            $this->assertTrue($assignment->fresh()->is_enabled);
        } finally {
            File::deleteDirectory($databaseRoot);
            File::deleteDirectory($storageRoot);
        }
    }

    public function test_module_cannot_be_provisioned_before_domain_is_verified(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true]);
        $module = Module::query()->create(['key' => 'hris', 'name' => 'HRIS', 'is_available' => true]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->post(route('central.tenants.modules.provision', [$tenant, $module]))
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('module');

        $this->assertDatabaseMissing('tenant_modules', [
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
        ]);
        $this->assertDatabaseCount('tenant_module_provisioning_operations', 0);
    }
}
