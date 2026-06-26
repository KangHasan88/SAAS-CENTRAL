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
        $module = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
            'manifest' => [
                'features' => [
                    ['key' => 'payroll', 'label' => 'Payroll', 'description' => 'Kelola payroll tenant.'],
                    ['key' => 'attendance', 'label' => 'Attendance', 'default' => true],
                ],
            ],
        ]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                '_module_id' => $module->getKey(),
                '_features_present' => '1',
                'features' => ['payroll' => '1'],
                'settings_json' => '{"max_users":25,"payroll":true}',
                'expires_at' => now()->addMonth()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status_module_id', $module->getKey());

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();

        $this->assertSame(25, $assignment->settings['max_users']);
        $this->assertTrue($assignment->settings['payroll']);
        $this->assertTrue($assignment->settings['features']['payroll']);
        $this->assertFalse($assignment->settings['features']['attendance']);
        $this->assertNotNull($assignment->expires_at);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.module.settings_updated',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_tenant_module_pricing_inputs_use_rupiah_and_are_stored_as_cents(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                '_module_id' => $module->getKey(),
                'settings_json' => '{"pricing":true}',
                'pricing_mode' => 'negotiated',
                'negotiated_price_idr' => '750.000',
                'commissioning_price_idr' => '1.250.000',
                'monthly_price_idr' => '500.000',
                'price_currency' => 'IDR',
                'commissioning_billing_status' => 'pending',
            ])
            ->assertRedirect()
            ->assertSessionHas('status_module_id', $module->getKey());

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();

        $this->assertSame(75000000, $assignment->negotiated_price_cents);
        $this->assertSame(125000000, $assignment->commissioning_price_cents);
        $this->assertSame(50000000, $assignment->monthly_price_cents);
    }

    public function test_tenant_module_settings_must_be_json_object(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'crm', 'name' => 'CRM', 'is_available' => true]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                '_module_id' => $module->getKey(),
                'settings_json' => '["bad"]',
            ])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('settings_json')
            ->assertSessionHasInput('_module_id', $module->getKey());

        $this->assertDatabaseMissing('tenant_modules', [
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
        ]);
    }

    public function test_tenant_module_settings_validation_redirects_to_tenant_detail_without_referer(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                '_module_id' => $module->getKey(),
                'settings_json' => '{"bad"',
            ])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('settings_json')
            ->assertSessionHasInput('_module_id', $module->getKey());
    }

    public function test_empty_tenant_module_settings_render_as_json_object(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);
        TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
            'settings' => [],
        ]);

        $this->actingAs($admin)
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('<textarea name="settings_json" rows="4">{}</textarea>', false);
    }

    public function test_legacy_empty_array_settings_input_is_treated_as_empty_object(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'crm', 'name' => 'CRM', 'is_available' => true]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                '_module_id' => $module->getKey(),
                'settings_json' => '[]',
            ])
            ->assertRedirect()
            ->assertSessionHas('status_module_id', $module->getKey());

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();

        $this->assertSame([], $assignment->settings);
    }

    public function test_unknown_feature_toggle_is_rejected(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'DMS',
            'is_available' => true,
            'manifest' => ['features' => ['documents']],
        ]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                '_module_id' => $module->getKey(),
                '_features_present' => '1',
                'features' => ['unknown' => '1'],
            ])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('features')
            ->assertSessionHasInput('_module_id', $module->getKey());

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
        Module::query()->create(['key' => 'dms', 'name' => 'Distribution Management', 'is_available' => true]);
        Module::query()->create([
            'key' => 'koperasi',
            'name' => 'Koperasi',
            'is_available' => true,
            'manifest' => ['features' => [['key' => 'members', 'label' => 'Anggota']]],
        ]);

        $this->actingAs($admin)
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('class="module-grid"', false)
            ->assertSeeInOrder(['Distribution Management', 'Koperasi'])
            ->assertSee('class="module-card"', false)
            ->assertSee('Pengaturan modul')
            ->assertSee('Feature toggle')
            ->assertSee('Anggota')
            ->assertSee('data-pricing-form', false)
            ->assertSee('Harga efektif invoice')
            ->assertSee('Ikut default modul')
            ->assertSee('Harga nego')
            ->assertSee('Free')
            ->assertSee('data-currency-input', false)
            ->assertSee('Simpan pengaturan')
            ->assertSee('data-submit-once', false);
    }
}
