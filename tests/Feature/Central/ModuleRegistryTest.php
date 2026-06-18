<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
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
            'sort_order' => 40,
            'is_available' => '1',
        ]);

        $response->assertRedirect(route('central.modules.index'));
        $this->assertDatabaseHas('modules', [
            'key' => 'learning',
            'name' => 'Learning Management',
            'is_available' => true,
            'sort_order' => 40,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.module.created',
            'actor_user_id' => $admin->getKey(),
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
            'name' => 'Document Management',
            'description' => 'Dokumen tenant.',
            'sort_order' => 25,
        ]);

        $response->assertRedirect(route('central.modules.index'));
        $module->refresh();

        $this->assertSame('dms', $module->key);
        $this->assertSame('Document Management', $module->name);
        $this->assertFalse($module->is_available);
        $this->assertSame(25, $module->sort_order);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.module.updated',
            'actor_user_id' => $admin->getKey(),
        ]);
    }
}
