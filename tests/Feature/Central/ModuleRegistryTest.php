<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Services\Central\RemoteModuleProvisioningSigner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_admin_can_create_module_registry_entry(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $response = $this->actingAs($admin)->post('/central/modules', [
            'key' => 'learning',
            'name' => 'Learning Management',
            'description' => 'Training internal tenant.',
            'deployment_mode' => 'embedded',
            'sort_order' => 40,
            'is_available' => '1',
        ]);

        $response->assertRedirect(route('central.modules.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseHas('modules', [
            'key' => 'learning',
            'name' => 'Learning Management',
            'deployment_mode' => 'embedded',
            'is_available' => true,
            'sort_order' => 40,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.module.created',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_module_default_price_input_uses_rupiah_and_is_stored_as_cents(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)->post(route('central.modules.store'), [
            'key' => 'dms',
            'name' => 'Document Management',
            'deployment_mode' => 'embedded',
            'sort_order' => 20,
            'pricing_model' => 'flat',
            'default_price_idr' => '5.000.000',
            'default_price_currency' => 'IDR',
            'is_available' => '1',
        ])->assertRedirect(route('central.modules.index'));

        $this->assertDatabaseHas('modules', [
            'key' => 'dms',
            'default_price_cents' => 500000000,
        ]);
    }

    public function test_central_admin_can_disable_module_platform_wide_without_renaming_key(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'DMS',
            'is_available' => true,
            'sort_order' => 20,
        ]);

        $response = $this->actingAs($admin)->put("/central/modules/{$module->getKey()}", [
            'key' => 'renamed-dms',
            'name' => 'Distribution Management',
            'description' => 'Distribusi tenant.',
            'deployment_mode' => 'embedded',
            'sort_order' => 25,
        ]);

        $response->assertRedirect(route('central.modules.index'))
            ->assertSessionHas('status');
        $module->refresh();

        $this->assertSame('dms', $module->key);
        $this->assertSame('Distribution Management', $module->name);
        $this->assertFalse($module->is_available);
        $this->assertSame(25, $module->sort_order);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.module.updated',
            'actor_user_id' => $admin->getKey(),
        ]);
    }

    public function test_module_key_must_be_lowercase_and_stable(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->from(route('central.modules.create'))
            ->post(route('central.modules.store'), [
                'key' => 'UpperCase',
                'name' => 'Invalid Module',
                'deployment_mode' => 'embedded',
                'sort_order' => 100,
            ])
            ->assertRedirect(route('central.modules.create'))
            ->assertSessionHasErrors('key');

        $this->assertDatabaseMissing('modules', ['name' => 'Invalid Module']);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'central.module.created']);
    }

    public function test_module_forms_use_shared_form_and_submission_patterns(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'Distribution Management',
            'is_available' => true,
        ]);

        $this->actingAs($admin)->get(route('central.modules.create'))
            ->assertOk()
            ->assertSee('class="card form-card form-grid"', false)
            ->assertSee('choice-card choice-card-inline', false)
            ->assertSee('data-deployment-form', false)
            ->assertSee('data-embedded-mode-note', false)
            ->assertSee('data-remote-config-panel', false)
            ->assertSee('Deployment modul')
            ->assertSee('Embedded mode')
            ->assertSee('Remote base URL')
            ->assertSee('data-currency-input', false)
            ->assertSee('Isi nominal rupiah')
            ->assertSee('data-submit-once', false);

        $this->actingAs($admin)->get(route('central.modules.edit', $module))
            ->assertOk()
            ->assertSee('Metadata modul')
            ->assertSee('Deployment modul')
            ->assertSee('data-deployment-mode', false)
            ->assertSee('Simpan perubahan')
            ->assertSee('data-submit-once', false);
    }

    public function test_central_admin_can_register_remote_module_endpoint(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)->post(route('central.modules.store'), [
            'key' => 'crm',
            'name' => 'CRM',
            'description' => 'Remote CRM tenant.',
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test/',
            'remote_health_path' => '/healthz',
            'remote_launch_path' => '/sso/launch',
            'manifest_json' => '{"version":"1.0.0","features":["customers"]}',
            'sort_order' => 50,
            'is_available' => '1',
        ])->assertRedirect(route('central.modules.index'));

        $module = Module::query()->where('key', 'crm')->firstOrFail();

        $this->assertTrue($module->isRemote());
        $this->assertSame('https://crm-module.example.test', $module->remote_base_url);
        $this->assertSame('https://crm-module.example.test/sso/launch', $module->launchUrl());
        $this->assertSame('https://crm-module.example.test/healthz', $module->healthUrl());
        $this->assertSame('1.0.0', $module->manifest['version']);
        $this->assertSame('1.0', $module->manifest['contract_version']);
        $this->assertSame('customers', $module->manifest['features'][0]['key']);
        $this->assertSame('Customers', $module->manifest['features'][0]['label']);

        $this->actingAs($admin)
            ->get(route('central.modules.index'))
            ->assertOk()
            ->assertSee('Remote')
            ->assertSee('https://crm-module.example.test');
    }

    public function test_remote_module_requires_base_url(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->from(route('central.modules.create'))
            ->post(route('central.modules.store'), [
                'key' => 'crm',
                'name' => 'CRM',
                'deployment_mode' => 'remote',
                'sort_order' => 50,
            ])
            ->assertRedirect(route('central.modules.create'))
            ->assertSessionHasErrors('remote_base_url');
    }

    public function test_module_manifest_contract_accepts_features_permissions_sections_and_navigation(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)->post(route('central.modules.store'), [
            'key' => 'learning',
            'name' => 'Learning Management',
            'deployment_mode' => 'embedded',
            'manifest_json' => json_encode([
                'contract_version' => '1.0',
                'version' => '2.1.0',
                'features' => [
                    ['key' => 'courses', 'label' => 'Courses', 'description' => 'Kelola course.', 'default' => true],
                ],
                'permissions' => [
                    ['key' => 'course_approve', 'label' => 'Approve course'],
                ],
                'transaction_sections' => [
                    ['key' => 'course_requests', 'title' => 'Course requests', 'description' => 'Request training.'],
                ],
                'navigation' => [
                    ['label' => 'Courses', 'icon' => 'bi-journal-bookmark'],
                ],
                'ignored_private_value' => 'not stored',
            ], JSON_THROW_ON_ERROR),
            'sort_order' => 70,
            'is_available' => '1',
        ])->assertRedirect(route('central.modules.index'));

        $module = Module::query()->where('key', 'learning')->firstOrFail();

        $this->assertSame('2.1.0', $module->manifest['version']);
        $this->assertSame('courses', $module->manifest['features'][0]['key']);
        $this->assertTrue($module->manifest['features'][0]['default_enabled']);
        $this->assertSame('course_approve', $module->manifest['permissions'][0]['key']);
        $this->assertSame('course_requests', $module->manifest['transaction_sections'][0]['key']);
        $this->assertSame('bi-journal-bookmark', $module->manifest['navigation'][0]['icon']);
        $this->assertArrayNotHasKey('ignored_private_value', $module->manifest);
    }

    public function test_invalid_module_manifest_contract_is_rejected(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->from(route('central.modules.create'))
            ->post(route('central.modules.store'), [
                'key' => 'bad_manifest',
                'name' => 'Bad Manifest',
                'deployment_mode' => 'embedded',
                'manifest_json' => '{"features":{"bad":"shape"}}',
                'sort_order' => 90,
            ])
            ->assertRedirect(route('central.modules.create'))
            ->assertSessionHasErrors('manifest_json');

        $this->assertDatabaseMissing('modules', ['key' => 'bad_manifest']);
    }

    public function test_module_registry_can_filter_by_search_and_availability(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        Module::query()->create([
            'key' => 'dms',
            'name' => 'Distribution Management',
            'description' => 'Distribusi tenant',
            'deployment_mode' => 'embedded',
            'is_available' => true,
        ]);
        Module::query()->create([
            'key' => 'koperasi',
            'name' => 'Koperasi',
            'description' => 'Simpan pinjam',
            'deployment_mode' => 'embedded',
            'is_available' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('central.modules.index', [
                'q' => 'distribution',
                'availability' => 'available',
            ]))
            ->assertOk()
            ->assertSee('Distribution Management')
            ->assertDontSee('Koperasi')
            ->assertSee('filter-card');
    }

    public function test_module_registry_can_filter_by_deployment_and_remote_health(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        Module::query()->create([
            'key' => 'dms',
            'name' => 'Document Management',
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://dms-module.example.test',
            'remote_health_status' => 'down',
            'is_available' => true,
        ]);
        Module::query()->create([
            'key' => 'koperasi',
            'name' => 'Koperasi',
            'deployment_mode' => 'embedded',
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('central.modules.index', [
                'deployment' => 'remote',
                'health' => 'down',
            ]))
            ->assertOk()
            ->assertSee('Document Management')
            ->assertSee('Down')
            ->assertDontSee('Koperasi');
    }

    public function test_module_registry_rejects_unknown_filter_values(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->get(route('central.modules.index', ['availability' => 'archived']))
            ->assertSessionHasErrors('availability');

        $this->actingAs($admin)
            ->get(route('central.modules.index', ['deployment' => 'external']))
            ->assertSessionHasErrors('deployment');

        $this->actingAs($admin)
            ->get(route('central.modules.index', ['health' => 'slow']))
            ->assertSessionHasErrors('health');
    }

    public function test_remote_module_health_callback_updates_registry_status(): void
    {
        $module = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'is_available' => true,
        ]);
        $checkedAt = now()->startOfSecond();
        $payload = app(RemoteModuleProvisioningSigner::class)->signHealth([
            'module_key' => 'crm',
            'status' => 'healthy',
            'message' => 'ok',
            'checked_at' => $checkedAt->toISOString(),
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-health.callback'), $payload)
            ->assertOk()
            ->assertJson(['accepted' => true, 'module_key' => 'crm', 'status' => 'healthy']);

        $module->refresh();
        $this->assertSame('healthy', $module->remote_health_status);
        $this->assertSame('ok', $module->remote_health_message);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.remote_module.health_callback',
            'auditable_id' => $module->getKey(),
        ]);

        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->get(route('central.modules.index'))
            ->assertOk()
            ->assertSee('Healthy')
            ->assertSee('ok');
    }

    public function test_remote_module_health_issue_creates_central_notification(): void
    {
        Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'is_available' => true,
        ]);
        $payload = app(RemoteModuleProvisioningSigner::class)->signHealth([
            'module_key' => 'crm',
            'status' => 'down',
            'message' => 'timeout from module VPS',
            'checked_at' => now()->toISOString(),
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-health.callback'), $payload)
            ->assertOk()
            ->assertJson(['accepted' => true, 'module_key' => 'crm', 'status' => 'down']);

        $this->assertDatabaseHas('central_notifications', [
            'category' => 'remote_health',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => 'Remote module CRM down',
            'message' => 'timeout from module VPS',
        ]);
    }

    public function test_remote_module_health_callback_rejects_tampering(): void
    {
        Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'is_available' => true,
        ]);
        $payload = app(RemoteModuleProvisioningSigner::class)->signHealth([
            'module_key' => 'crm',
            'status' => 'healthy',
            'message' => 'ok',
            'checked_at' => now()->toISOString(),
            'expires' => now()->addMinute()->getTimestamp(),
        ]);
        $payload['status'] = 'down';

        $this->postJson(route('module-health.callback'), $payload)
            ->assertForbidden()
            ->assertJson(['accepted' => false]);
    }

    public function test_remote_module_health_callback_ignores_stale_status(): void
    {
        $latestCheckedAt = now()->startOfSecond();
        $module = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'remote_health_status' => 'healthy',
            'remote_health_message' => 'ok',
            'remote_health_checked_at' => $latestCheckedAt,
            'is_available' => true,
        ]);

        $payload = app(RemoteModuleProvisioningSigner::class)->signHealth([
            'module_key' => 'crm',
            'status' => 'down',
            'message' => 'late timeout',
            'checked_at' => $latestCheckedAt->copy()->subMinute()->toISOString(),
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-health.callback'), $payload)
            ->assertOk()
            ->assertJson([
                'accepted' => true,
                'stale' => true,
                'module_key' => 'crm',
                'status' => 'healthy',
            ]);

        $module->refresh();
        $this->assertSame('healthy', $module->remote_health_status);
        $this->assertSame('ok', $module->remote_health_message);
        $this->assertTrue($module->remote_health_checked_at->equalTo($latestCheckedAt));
        $this->assertDatabaseMissing('audit_logs', [
            'event' => 'central.remote_module.health_callback',
            'auditable_id' => $module->getKey(),
        ]);
    }
}
