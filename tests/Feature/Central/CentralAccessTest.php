<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_regular_user_cannot_access_central(): void
    {
        $this->get('/central')->assertRedirect('/central/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/central')->assertForbidden();
    }

    public function test_active_central_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->get('/central')
            ->assertOk()
            ->assertSee('Platform Central');
    }

    public function test_tenant_is_created_pending_with_disabled_module_assignments(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $module = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);

        $response = $this->actingAs($admin)->post('/central/tenants', [
            'name' => 'PT Alpha',
            'slug' => 'pt-alpha',
            'host' => 'alpha.example.test',
            'timezone' => 'Asia/Jakarta',
            'modules' => [$module->getKey()],
        ]);

        $tenant = Tenant::query()->where('slug', 'pt-alpha')->firstOrFail();

        $response->assertRedirect(route('central.tenants.show', $tenant));
        $this->assertSame('pending', $tenant->status);
        $this->assertNull($tenant->domains()->firstOrFail()->verified_at);
        $this->assertFalse($tenant->moduleAssignments()->firstOrFail()->is_enabled);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.tenant.created',
            'actor_user_id' => $admin->getKey(),
        ]);
    }
}
