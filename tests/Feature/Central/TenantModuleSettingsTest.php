<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantModuleSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_admin_can_update_tenant_module_settings_and_expiry(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'hris', 'name' => 'HRIS', 'is_available' => true]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                'settings_json' => '{"max_users":25,"payroll":true}',
                'expires_at' => now()->addMonth()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();

        $this->assertSame(25, $assignment->settings['max_users']);
        $this->assertTrue($assignment->settings['payroll']);
        $this->assertNotNull($assignment->expires_at);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.module.settings_updated',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_tenant_module_settings_must_be_json_object(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                'settings_json' => '["bad"]',
            ])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('settings_json');

        $this->assertDatabaseMissing('tenant_modules', [
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
        ]);
    }

    public function test_tenant_detail_renders_each_available_module_as_a_separate_card(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        Module::query()->create(['key' => 'dms', 'name' => 'Document Management', 'is_available' => true]);
        Module::query()->create(['key' => 'koperasi', 'name' => 'Koperasi', 'is_available' => true]);

        $this->actingAs($admin)
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('class="module-grid"', false)
            ->assertSeeInOrder(['Document Management', 'Koperasi'])
            ->assertSee('class="module-card"', false)
            ->assertSee('Pengaturan modul')
            ->assertSee('Simpan pengaturan');
    }
}
