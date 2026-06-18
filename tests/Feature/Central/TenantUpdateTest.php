<?php

namespace Tests\Feature\Central;

use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_admin_can_update_tenant_and_changed_domain_requires_reverification(): void
    {
        $admin = $this->centralAdmin();
        $tenant = Tenant::query()->create(['name' => 'PT Lama', 'slug' => 'pt-lama', 'status' => 'active', 'timezone' => 'Asia/Jakarta']);
        $domain = $tenant->domains()->create(['host' => 'lama.example.test', 'is_primary' => true, 'verified_at' => now()]);

        $this->actingAs($admin)->put(route('central.tenants.update', $tenant), [
            'name' => 'PT Baru',
            'slug' => 'pt-baru',
            'host' => 'baru.example.test',
            'timezone' => 'Asia/Makassar',
        ])->assertRedirect(route('central.tenants.show', $tenant))->assertSessionHas('status');

        $tenant->refresh();
        $domain->refresh();
        $this->assertSame('PT Baru', $tenant->name);
        $this->assertSame('pt-baru', $tenant->slug);
        $this->assertSame('Asia/Makassar', $tenant->timezone);
        $this->assertSame('baru.example.test', $domain->host);
        $this->assertNull($domain->verified_at);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->getKey(), 'event' => 'central.tenant.updated', 'actor_user_id' => $admin->getKey()]);
    }

    public function test_update_rejects_duplicate_slug_and_domain_without_partial_changes(): void
    {
        $admin = $this->centralAdmin();
        $first = Tenant::query()->create(['name' => 'Tenant Satu', 'slug' => 'tenant-satu']);
        $first->domains()->create(['host' => 'satu.example.test', 'is_primary' => true]);
        $second = Tenant::query()->create(['name' => 'Tenant Dua', 'slug' => 'tenant-dua']);
        $second->domains()->create(['host' => 'dua.example.test', 'is_primary' => true]);

        $this->actingAs($admin)->from(route('central.tenants.edit', $second))->put(route('central.tenants.update', $second), [
            'name' => 'Nama Tidak Tersimpan',
            'slug' => 'tenant-satu',
            'host' => 'satu.example.test',
            'timezone' => 'Asia/Jakarta',
        ])->assertRedirect(route('central.tenants.edit', $second))->assertSessionHasErrors(['slug', 'host']);

        $this->assertSame('Tenant Dua', $second->fresh()->name);
        $this->assertSame('dua.example.test', $second->domains()->firstOrFail()->host);
        $this->assertDatabaseMissing('audit_logs', ['tenant_id' => $second->getKey(), 'event' => 'central.tenant.updated']);
    }

    public function test_edit_page_uses_current_tenant_values(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Form', 'slug' => 'pt-form', 'timezone' => 'Asia/Jayapura']);
        $tenant->domains()->create(['host' => 'form.example.test', 'is_primary' => true]);

        $this->actingAs($this->centralAdmin())->get(route('central.tenants.edit', $tenant))
            ->assertOk()->assertSee('Edit registry tenant')->assertSee('PT Form')->assertSee('form.example.test')->assertSee('Simpan perubahan');
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
