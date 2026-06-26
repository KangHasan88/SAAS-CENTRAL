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

    public function test_update_rejects_reserved_slug_and_platform_subdomain_without_partial_changes(): void
    {
        config(['tenancy.base_domain' => 'saas.kurmigo.id']);

        $admin = $this->centralAdmin();
        $tenant = Tenant::query()->create(['name' => 'Tenant Aman', 'slug' => 'tenant-aman']);
        $tenant->domains()->create(['host' => 'tenant-aman.saas.kurmigo.id', 'is_primary' => true]);

        $this->actingAs($admin)
            ->from(route('central.tenants.edit', $tenant))
            ->put(route('central.tenants.update', $tenant), [
                'name' => 'Tenant Tidak Tersimpan',
                'slug' => 'www',
                'host' => 'admin.saas.kurmigo.id',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(route('central.tenants.edit', $tenant))
            ->assertSessionHasErrors(['slug', 'host']);

        $tenant->refresh();

        $this->assertSame('Tenant Aman', $tenant->name);
        $this->assertSame('tenant-aman', $tenant->slug);
        $this->assertSame('tenant-aman.saas.kurmigo.id', $tenant->domains()->firstOrFail()->host);
    }

    public function test_update_keeps_segment_and_billing_profile_consistent(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'PT Segment',
            'slug' => 'pt-segment',
            'timezone' => 'Asia/Jakarta',
            'segment' => 'enterprise',
            'billing_profile' => 'enterprise_standard',
        ]);
        $tenant->domains()->create(['host' => 'segment.example.test', 'is_primary' => true]);

        $this->actingAs($this->centralAdmin())
            ->put(route('central.tenants.update', $tenant), [
                'name' => 'PT Segment',
                'slug' => 'pt-segment',
                'host' => 'segment.example.test',
                'timezone' => 'Asia/Jakarta',
                'segment' => 'enterprise',
                'billing_profile' => 'assisted_digitalization',
            ])
            ->assertRedirect(route('central.tenants.show', $tenant));

        $tenant->refresh();

        $this->assertSame('umkm', $tenant->segment);
        $this->assertSame('assisted_digitalization', $tenant->billing_profile);
    }

    public function test_update_can_store_individual_tax_profile(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Budi Santoso',
            'slug' => 'budi-santoso',
            'timezone' => 'Asia/Jakarta',
        ]);
        $tenant->domains()->create(['host' => 'budi.example.test', 'is_primary' => true]);

        $this->actingAs($this->centralAdmin())
            ->put(route('central.tenants.update', $tenant), [
                'name' => 'Budi Santoso',
                'slug' => 'budi-santoso',
                'host' => 'budi.example.test',
                'timezone' => 'Asia/Jakarta',
                'segment' => 'umkm',
                'billing_profile' => 'assisted_digitalization',
                'customer_type' => 'individual',
                'tax_treatment' => 'non_taxable',
                'tax_identifier' => '3273010101010001',
                'billing_address' => 'Jl. Contoh No. 1',
            ])
            ->assertRedirect(route('central.tenants.show', $tenant));

        $tenant->refresh();

        $this->assertSame('individual', $tenant->customer_type);
        $this->assertSame('non_taxable', $tenant->tax_treatment);
        $this->assertSame('3273010101010001', $tenant->tax_identifier);
        $this->assertSame('Jl. Contoh No. 1', $tenant->billing_address);
    }

    public function test_edit_page_uses_current_tenant_values(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Form', 'slug' => 'pt-form', 'timezone' => 'Asia/Jayapura']);
        $tenant->domains()->create(['host' => 'form.example.test', 'is_primary' => true]);

        $this->actingAs($this->centralAdmin())->get(route('central.tenants.edit', $tenant))
            ->assertOk()
            ->assertSee('Edit registry tenant')
            ->assertSee('PT Form')
            ->assertSee('form.example.test')
            ->assertSee('Perlakuan pajak')
            ->assertSee('Kena pajak standar')
            ->assertSee('Customer non-PKP')
            ->assertSee('Tidak kena pajak')
            ->assertSee('Dibebaskan pajak')
            ->assertSee('Simpan perubahan')
            ->assertSee('data-submit-once', false);
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
