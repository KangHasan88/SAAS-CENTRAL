<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_access_permission_protected_central_routes(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'is_central_admin' => true,
            'central_role' => 'super_admin',
            'status' => 'active',
        ])->save();

        $this->actingAs($admin)->get(route('central.modules.index'))->assertOk();
    }

    public function test_limited_central_admin_can_only_access_granted_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'is_central_admin' => true,
            'central_role' => 'operator',
            'central_permissions' => ['central.audit.view'],
            'status' => 'active',
        ])->save();

        $this->actingAs($admin)->get(route('central.audit-logs.index'))->assertOk();
        $this->actingAs($admin)->get(route('central.modules.index'))->assertForbidden();
    }

    public function test_limited_central_admin_with_module_permission_can_manage_modules(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'is_central_admin' => true,
            'central_role' => 'operator',
            'central_permissions' => ['central.modules.manage'],
            'status' => 'active',
        ])->save();

        $this->actingAs($admin)
            ->post(route('central.modules.store'), [
                'key' => 'crm',
                'name' => 'CRM',
                'deployment_mode' => 'embedded',
                'sort_order' => 50,
                'is_available' => '1',
            ])
            ->assertRedirect(route('central.modules.index'));

        $this->assertDatabaseHas('modules', ['key' => 'crm']);
    }

    public function test_module_permission_does_not_grant_tenant_management(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'is_central_admin' => true,
            'central_role' => 'operator',
            'central_permissions' => ['central.modules.manage'],
            'status' => 'active',
        ])->save();
        Module::query()->create(['key' => 'hris', 'name' => 'HRIS', 'is_available' => true]);

        $this->actingAs($admin)->get(route('central.tenants.index'))->assertForbidden();
    }
}
