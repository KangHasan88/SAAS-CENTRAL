<?php

namespace Tests\Feature\Central;

use App\Models\Central\Tenant;
use App\Models\Central\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_admin_can_register_tenant_user_with_normalized_scoped_identity(): void
    {
        $tenant = $this->tenant('alpha');

        $this->actingAs($this->centralAdmin())
            ->post(route('central.tenants.users.store', $tenant), [
                'name' => 'Budi Santoso',
                'email' => '  BUDI@Example.Test ',
                'role' => 'tenant_admin',
            ])
            ->assertRedirect(route('central.tenants.users.index', $tenant))
            ->assertSessionHas('status');

        $tenantUser = TenantUser::query()->firstOrFail();
        $this->assertSame($tenant->getKey(), $tenantUser->tenant_id);
        $this->assertSame('budi@example.test', $tenantUser->email);
        $this->assertSame('invited', $tenantUser->status);
        $this->assertSame('tenant_admin', $tenantUser->profile['role']);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.tenant_user.invited',
        ]);
    }

    public function test_central_admin_can_register_tenant_user_with_temporary_password(): void
    {
        $tenant = $this->tenant('alpha');

        $this->actingAs($this->centralAdmin())
            ->post(route('central.tenants.users.store', $tenant), [
                'name' => 'Rina Admin',
                'email' => 'rina@example.test',
                'role' => 'tenant_admin',
                'temporary_password' => 'StrongPass123!',
                'temporary_password_confirmation' => 'StrongPass123!',
            ])
            ->assertRedirect(route('central.tenants.users.index', $tenant))
            ->assertSessionHas('status');

        $tenantUser = TenantUser::query()->firstOrFail();
        $this->assertTrue(Hash::check('StrongPass123!', $tenantUser->password));
        $this->assertNotNull($tenantUser->password_set_at);
        $this->assertTrue($tenantUser->password_must_be_changed);
        $this->assertDatabaseMissing('audit_logs', [
            'new_values' => 'StrongPass123!',
        ]);
    }

    public function test_central_admin_can_register_and_activate_tenant_user_in_one_flow(): void
    {
        $tenant = $this->tenant('alpha');
        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->post(route('central.tenants.users.store', $tenant), [
                'name' => 'Portal Admin',
                'email' => 'portal-admin@example.test',
                'role' => 'tenant_admin',
                'temporary_password' => 'StrongPass123!',
                'temporary_password_confirmation' => 'StrongPass123!',
                'activate_now' => '1',
            ])
            ->assertRedirect(route('central.tenants.users.index', $tenant))
            ->assertSessionHas('status', 'User tenant berhasil didaftarkan dan diaktifkan.');

        $tenantUser = TenantUser::query()->where('email', 'portal-admin@example.test')->firstOrFail();

        $this->assertTrue($tenantUser->isActive());
        $this->assertNotNull($tenantUser->password_set_at);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.tenant_user.invited',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.tenant_user.activated',
        ]);
    }

    public function test_duplicate_email_is_rejected_inside_the_same_tenant(): void
    {
        $tenant = $this->tenant('alpha');
        $tenant->users()->create([
            'name' => 'Existing',
            'email' => 'budi@example.test',
            'status' => 'invited',
        ]);

        $this->actingAs($this->centralAdmin())
            ->from(route('central.tenants.users.create', $tenant))
            ->post(route('central.tenants.users.store', $tenant), [
                'name' => 'Duplicate',
                'email' => 'BUDI@example.test',
                'role' => 'member',
            ])
            ->assertRedirect(route('central.tenants.users.create', $tenant))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, $tenant->users()->count());
    }

    public function test_central_admin_can_activate_and_suspend_tenant_user_with_audit(): void
    {
        $tenant = $this->tenant('alpha');
        $tenantUser = $tenant->users()->create([
            'name' => 'Sari',
            'email' => 'sari@example.test',
            'status' => 'invited',
        ]);
        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->put(route('central.tenants.users.status.update', [$tenant, $tenantUser]), ['status' => 'active'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($tenantUser->fresh()->isActive());
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.tenant_user.activated',
        ]);

        $this->actingAs($admin)
            ->put(route('central.tenants.users.status.update', [$tenant, $tenantUser]), ['status' => 'suspended'])
            ->assertRedirect();

        $this->assertSame('suspended', $tenantUser->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.tenant_user.suspended',
        ]);
    }

    public function test_nested_status_route_rejects_user_from_another_tenant(): void
    {
        $alpha = $this->tenant('alpha');
        $beta = $this->tenant('beta');
        $betaUser = $beta->users()->create([
            'name' => 'Beta User',
            'email' => 'user@example.test',
            'status' => 'invited',
        ]);

        $this->actingAs($this->centralAdmin())
            ->put(route('central.tenants.users.status.update', [$alpha, $betaUser]), ['status' => 'active'])
            ->assertNotFound();

        $this->assertSame('invited', $betaUser->fresh()->status);
    }

    public function test_tenant_user_pages_follow_the_shared_ui_pattern(): void
    {
        $tenant = $this->tenant('alpha');
        $admin = $this->centralAdmin();

        $this->actingAs($admin)->get(route('central.tenants.users.index', $tenant))
            ->assertOk()
            ->assertSee('User tenant')
            ->assertSee('filter-card')
            ->assertSee('Credential')
            ->assertSee('data-submit-once', false)
            ->assertSee('Credential tenant bisa disiapkan');

        $this->actingAs($admin)->get(route('central.tenants.users.create', $tenant))
            ->assertOk()
            ->assertSee('class="card form-card form-grid"', false)
            ->assertSee('Temporary password')
            ->assertSee('Aktifkan setelah dibuat')
            ->assertSee('data-submit-once', false);
    }

    public function test_central_admin_can_reset_tenant_user_password_with_audit(): void
    {
        $tenant = $this->tenant('alpha');
        $tenantUser = $tenant->users()->create([
            'name' => 'Reset User',
            'email' => 'reset@example.test',
            'status' => 'active',
            'password' => 'OldStrongPass123!',
            'password_set_at' => now()->subDay(),
            'password_must_be_changed' => false,
        ]);
        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->get(route('central.tenants.users.password.edit', [$tenant, $tenantUser]))
            ->assertOk()
            ->assertSee('Reset password tenant user')
            ->assertSee('data-submit-once', false);

        $this->actingAs($admin)
            ->put(route('central.tenants.users.password.update', [$tenant, $tenantUser]), [
                'password' => 'NewStrongPass123!',
                'password_confirmation' => 'NewStrongPass123!',
            ])
            ->assertRedirect(route('central.tenants.users.index', $tenant))
            ->assertSessionHas('status');

        $tenantUser->refresh();
        $this->assertTrue(Hash::check('NewStrongPass123!', $tenantUser->password));
        $this->assertTrue($tenantUser->password_must_be_changed);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.tenant_user.password_reset',
        ]);
    }

    public function test_nested_password_route_rejects_user_from_another_tenant(): void
    {
        $alpha = $this->tenant('alpha');
        $beta = $this->tenant('beta');
        $betaUser = $beta->users()->create([
            'name' => 'Beta User',
            'email' => 'beta@example.test',
            'status' => 'active',
        ]);

        $this->actingAs($this->centralAdmin())
            ->put(route('central.tenants.users.password.update', [$alpha, $betaUser]), [
                'password' => 'NewStrongPass123!',
                'password_confirmation' => 'NewStrongPass123!',
            ])
            ->assertNotFound();
    }

    public function test_tenant_user_index_can_filter_by_search_status_and_role(): void
    {
        $tenant = $this->tenant('alpha');
        $tenant->users()->create([
            'name' => 'Sari Tenant',
            'email' => 'sari@example.test',
            'status' => 'active',
            'profile' => ['role' => 'tenant_admin'],
        ]);
        $tenant->users()->create([
            'name' => 'Budi Manager',
            'email' => 'budi@example.test',
            'status' => 'suspended',
            'profile' => ['role' => 'manager'],
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.users.index', [
                'tenant' => $tenant,
                'q' => 'sari',
                'status' => 'active',
                'role' => 'tenant_admin',
            ]))
            ->assertOk()
            ->assertSee('Sari Tenant')
            ->assertDontSee('Budi Manager');
    }

    public function test_tenant_user_index_rejects_unknown_filters(): void
    {
        $tenant = $this->tenant('alpha');

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.users.index', [
                'tenant' => $tenant,
                'status' => 'deleted',
            ]))
            ->assertSessionHasErrors('status');
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => str($slug)->title()->toString(),
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
