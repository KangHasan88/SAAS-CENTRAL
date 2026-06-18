<?php

namespace Tests\Feature\Central;

use App\Models\Central\Tenant;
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

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
