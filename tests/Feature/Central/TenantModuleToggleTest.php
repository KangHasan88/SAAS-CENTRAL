<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantModuleToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_cannot_be_enabled_before_database_and_storage_are_ready(): void
    {
        [$admin, $tenant, $module] = $this->fixtures();

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->put(route('central.tenants.modules.update', [$tenant, $module]), ['enabled' => true])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('enabled');

        $this->assertFalse($tenant->moduleAssignments()->firstOrFail()->is_enabled);
    }

    public function test_ready_module_can_be_enabled_and_the_change_is_audited(): void
    {
        [$admin, $tenant, $module, $assignment] = $this->fixtures();

        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'tenant_hris',
            'username' => 'tenant_hris',
            'password' => 'secret-value',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.update', [$tenant, $module]), ['enabled' => true])
            ->assertRedirect();

        $this->assertTrue($assignment->fresh()->is_enabled);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.module.enabled',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_ready_module_cannot_be_enabled_before_domain_is_verified(): void
    {
        [$admin, $tenant, $module, $assignment] = $this->fixtures(false);

        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'tenant_hris',
            'username' => 'tenant_hris',
            'password' => 'secret-value',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->put(route('central.tenants.modules.update', [$tenant, $module]), ['enabled' => true])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('enabled');

        $this->assertFalse($assignment->fresh()->is_enabled);
    }

    private function fixtures(bool $verifiedDomain = true): array
    {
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
            'verified_at' => $verifiedDomain ? now() : null,
        ]);
        $module = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);
        $assignment = TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
            'is_enabled' => false,
        ]);

        return [$admin, $tenant, $module, $assignment];
    }
}
