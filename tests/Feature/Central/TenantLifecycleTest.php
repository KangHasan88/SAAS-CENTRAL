<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_requires_verified_domain_before_activation(): void
    {
        $admin = $this->centralAdmin();
        $tenant = Tenant::query()->create([
            'name' => 'PT Alpha',
            'slug' => 'pt-alpha',
            'status' => 'pending',
        ]);
        $domain = $tenant->domains()->create([
            'host' => 'alpha.example.test',
            'is_primary' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('central.tenants.status.update', $tenant), ['status' => 'active'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->put(route('central.tenants.domains.verify', [$tenant, $domain]))
            ->assertRedirect();

        $this->actingAs($admin)
            ->put(route('central.tenants.status.update', $tenant), ['status' => 'active'])
            ->assertRedirect();

        $tenant->refresh();

        $this->assertSame('active', $tenant->status);
        $this->assertNotNull($tenant->activated_at);
        $this->assertNull($tenant->suspended_at);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.tenant_domain.verified',
            'actor_user_id' => $admin->getKey(),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.tenant.activated',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_suspending_tenant_records_status_and_audit(): void
    {
        $admin = $this->centralAdmin();
        $tenant = Tenant::query()->create([
            'name' => 'PT Beta',
            'slug' => 'pt-beta',
            'status' => 'active',
            'activated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('central.tenants.status.update', $tenant), ['status' => 'suspended'])
            ->assertRedirect();

        $tenant->refresh();

        $this->assertSame('suspended', $tenant->status);
        $this->assertNotNull($tenant->suspended_at);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.tenant.suspended',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_tenant_with_assigned_module_requires_ready_enabled_module_before_activation(): void
    {
        $admin = $this->centralAdmin();
        $tenant = Tenant::query()->create(['name' => 'PT Gamma', 'slug' => 'pt-gamma', 'status' => 'pending']);
        $tenant->domains()->create(['host' => 'gamma.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);
        $assignment = $tenant->moduleAssignments()->create(['module_id' => $module->getKey(), 'is_enabled' => false]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->put(route('central.tenants.status.update', $tenant), ['status' => 'active'])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('status');

        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant-dms.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);
        $assignment->forceFill(['is_enabled' => true, 'enabled_at' => now()])->save();

        $this->actingAs($admin)
            ->put(route('central.tenants.status.update', $tenant), ['status' => 'active'])
            ->assertRedirect();

        $this->assertSame('active', $tenant->fresh()->status);
    }

    public function test_suspended_tenant_page_explains_module_blockers_for_reactivation(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'PT Delta',
            'slug' => 'pt-delta',
            'status' => 'suspended',
            'timezone' => 'Asia/Jakarta',
        ]);
        $tenant->domains()->create([
            'host' => 'delta.example.test',
            'is_primary' => true,
            'verified_at' => now(),
        ]);
        $module = Module::query()->create([
            'key' => 'koperasi',
            'name' => 'Koperasi',
            'is_available' => true,
        ]);
        $tenant->moduleAssignments()->create([
            'module_id' => $module->getKey(),
            'is_enabled' => false,
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('class="metric-value"', false)
            ->assertSee('Yang harus diselesaikan sebelum mengaktifkan tenant')
            ->assertSee('Koperasi')
            ->assertSee('Database belum siap, storage belum siap, modul belum aktif.')
            ->assertSee('Aktifkan tenant');
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
