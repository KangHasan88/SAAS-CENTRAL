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
        $this->get(route('central.dashboard'))->assertRedirect('/central/login');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('central.dashboard'))
            ->assertRedirect('/central/login')
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_active_central_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->get(route('central.dashboard'))
            ->assertOk()
            ->assertSee('Platform Central');
    }

    public function test_authenticated_central_admin_is_redirected_away_from_login_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->get('/central/login')
            ->assertRedirect(route('central.dashboard'));
    }

    public function test_authenticated_non_central_user_gets_clean_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/central/login')
            ->assertOk()
            ->assertSee('Platform Central');

        $this->assertGuest();
    }

    public function test_reset_session_clears_central_cookies_and_returns_to_login(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $response = $this->actingAs($admin)
            ->get(route('central.session.reset'))
            ->assertOk()
            ->assertSee('Membersihkan session Central')
            ->assertSee('window.location.replace', false);

        $response->assertHeader('Cache-Control');
        $this->assertGuest();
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

    public function test_tenant_billing_profile_keeps_segment_consistent_on_create(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)->post('/central/tenants', [
            'name' => 'PT UMKM',
            'slug' => 'pt-umkm',
            'host' => 'umkm.example.test',
            'timezone' => 'Asia/Jakarta',
            'segment' => 'enterprise',
            'billing_profile' => 'assisted_digitalization',
        ])->assertRedirect();

        $this->assertDatabaseHas('tenants', [
            'slug' => 'pt-umkm',
            'segment' => 'umkm',
            'billing_profile' => 'assisted_digitalization',
        ]);
    }

    public function test_tenant_default_domain_is_generated_from_slug_when_base_domain_is_configured(): void
    {
        config(['tenancy.base_domain' => 'saas.kurmigo.id']);

        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $response = $this->actingAs($admin)->post('/central/tenants', [
            'name' => 'PT Demo Nusantara',
            'slug' => 'demo-nusantara',
            'timezone' => 'Asia/Jakarta',
        ]);

        $tenant = Tenant::query()->where('slug', 'demo-nusantara')->firstOrFail();

        $response->assertRedirect(route('central.tenants.show', $tenant));
        $this->assertDatabaseHas('tenant_domains', [
            'tenant_id' => $tenant->getKey(),
            'host' => 'demo-nusantara.saas.kurmigo.id',
            'is_primary' => true,
        ]);
    }

    public function test_reserved_tenant_slug_and_platform_subdomain_are_rejected(): void
    {
        config(['tenancy.base_domain' => 'saas.kurmigo.id']);

        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        $this->actingAs($admin)
            ->from(route('central.tenants.create'))
            ->post('/central/tenants', [
                'name' => 'Reserved Central',
                'slug' => 'central',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(route('central.tenants.create'))
            ->assertSessionHasErrors(['slug']);

        $this->actingAs($admin)
            ->from(route('central.tenants.create'))
            ->post('/central/tenants', [
                'name' => 'Reserved API',
                'slug' => 'tenant-api',
                'host' => 'api.saas.kurmigo.id',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(route('central.tenants.create'))
            ->assertSessionHasErrors(['host']);

        $this->assertDatabaseMissing('tenants', ['slug' => 'central']);
        $this->assertDatabaseMissing('tenant_domains', ['host' => 'api.saas.kurmigo.id']);
    }
}
