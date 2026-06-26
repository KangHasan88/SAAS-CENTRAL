<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\JournalEntry;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralUiPatternTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_sidebar_uses_menu_clusters(): void
    {
        $this->actingAs($this->centralAdmin())
            ->get(route('central.dashboard'))
            ->assertOk()
            ->assertSee('nav-group', false)
            ->assertSeeInOrder(['Platform', 'Dashboard', 'Tenant', 'Modul', 'Commercial', 'Billing', 'Finance', 'Accounting', 'Accounting / GL', 'Reporting', 'Tax Center', 'Governance', 'Notification', 'Audit Log', 'Settings', 'Keamanan']);
    }

    public function test_tenant_create_form_uses_shared_form_and_submission_patterns(): void
    {
        config(['tenancy.base_domain' => 'saas.kurmigo.id']);

        Module::query()->create([
            'key' => 'dms',
            'name' => 'Distribution Management',
            'description' => 'Distribusi tenant.',
            'is_available' => true,
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.create'))
            ->assertOk()
            ->assertSee('class="card form-card form-grid"', false)
            ->assertSee('choice-card', false)
            ->assertSee('data-tenant-domain-form', false)
            ->assertSee('data-billing-segment', false)
            ->assertSee('data-billing-profile', false)
            ->assertSee('Segment dan billing profile otomatis sinkron agar laporan tenant tidak bias.')
            ->assertSee('*.saas.kurmigo.id')
            ->assertSee('data-submit-once', false)
            ->assertSee('data-loading-text="Membuat tenant..."', false);
    }

    public function test_module_feedback_is_scoped_to_its_module_card(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);

        $this->actingAs($this->centralAdmin())
            ->withSession(['status' => 'Pengaturan modul berhasil diperbarui.', 'status_module_id' => $module->getKey()])
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('class="module-feedback"', false)
            ->assertSee('Pengaturan modul berhasil diperbarui.');
    }

    public function test_tenant_list_can_filter_by_search_domain_and_status(): void
    {
        $active = Tenant::query()->create(['name' => 'Alpha Company', 'slug' => 'alpha-company', 'status' => 'active']);
        $active->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true]);
        $module = Module::query()->create(['key' => 'dms-list', 'name' => 'DMS List', 'is_available' => true]);
        $assignment = $active->moduleAssignments()->create(['module_id' => $module->getKey(), 'is_enabled' => true, 'enabled_at' => now()]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'list.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);
        $active->users()->create([
            'name' => 'Alpha Admin',
            'email' => 'alpha-admin@example.test',
            'status' => 'active',
            'profile' => ['role' => 'tenant_admin'],
            'password' => 'StrongPass123!',
            'password_set_at' => now(),
        ]);
        Tenant::query()->create(['name' => 'Beta Company', 'slug' => 'beta-company', 'status' => 'suspended']);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.index', ['q' => 'alpha.example', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Alpha Company')
            ->assertSee('alpha.example.test')
            ->assertSee('1/1 modul siap')
            ->assertSee('1 user aktif')
            ->assertDontSee('Beta Company')
            ->assertSee('Reset');
    }

    public function test_tenant_list_rejects_unknown_status_filter(): void
    {
        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.index', ['status' => 'deleted']))
            ->assertSessionHasErrors('status');
    }

    public function test_dashboard_shows_actionable_recent_tenant_summary(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Dashboard', 'slug' => 'pt-dashboard', 'status' => 'pending']);
        $tenant->domains()->create(['host' => 'dashboard.example.test', 'is_primary' => true]);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);
        $assignment = $tenant->moduleAssignments()->create(['module_id' => $module->getKey(), 'is_enabled' => false]);
        $assignment->provisioningOperations()->create([
            'status' => 'failed',
            'message' => 'Remote provisioning timeout',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
        Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'remote_health_status' => 'down',
            'remote_health_message' => 'timeout',
            'remote_health_checked_at' => now(),
        ]);
        AuditLog::query()->create([
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.auth.login',
            'auditable_type' => 'tenant_user',
            'auditable_id' => '019edb20-f601-7033-afc1-9f59c3636296',
            'new_values' => ['email' => 'tenant-admin@example.test'],
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-DASH-001',
            'status' => 'partial',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(3)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 25000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-DASH-001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 25000000,
            'received_at' => now(),
        ]);
        JournalEntry::query()->create([
            'number' => 'JE-DASH-001',
            'posted_on' => now()->toDateString(),
            'source' => 'payment',
            'memo' => 'Dashboard journal',
            'status' => 'posted',
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas tenant 24 jam')
            ->assertSee('Aktivitas terbaru')
            ->assertSee('tenant.auth.login')
            ->assertSee('tenant-admin@example.test')
            ->assertSee('Tenant menunggu setup')
            ->assertSee('PT Dashboard')
            ->assertSee('dashboard.example.test')
            ->assertSee('1 modul')
            ->assertSee('Semua tenant')
            ->assertSee('Remote module monitor')
            ->assertSee('CRM')
            ->assertSee('https://crm-module.example.test')
            ->assertSee('Down')
            ->assertSee('timeout')
            ->assertSee('1 health issue')
            ->assertSee('Tenant-module membutuhkan tindakan')
            ->assertSee('Remote provisioning timeout')
            ->assertSee('1 provisioning gagal')
            ->assertSee('Butuh tindakan')
            ->assertSee('Invoice membutuhkan follow-up')
            ->assertSee('INV-DASH-001')
            ->assertSee('partial')
            ->assertSee('Billing Central')
            ->assertSee('Journal posted')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 750.000')
            ->assertSee('Operational command center')
            ->assertSee('Tenant belum aktif atau suspended')
            ->assertSee('Modul tanpa DB/storage siap')
            ->assertSee('Remote provisioning pending')
            ->assertSee('Provisioning gagal perlu retry')
            ->assertSee('Remote module degraded/down')
            ->assertSee('Invoice overdue perlu follow-up');
    }

    public function test_global_search_finds_core_central_records(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'PT Searchable Nusantara',
            'slug' => 'searchable-nusantara',
            'status' => 'active',
            'segment' => 'umkm',
            'billing_profile' => 'assisted_digitalization',
        ]);
        $tenant->domains()->create([
            'host' => 'searchable.saas.test',
            'is_primary' => true,
            'verified_at' => now(),
        ]);
        $module = Module::query()->create([
            'key' => 'search-dms',
            'name' => 'Search DMS',
            'is_available' => true,
            'default_price_cents' => 12500000,
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-SEARCH-001',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(14)->toDateString(),
            'subtotal_cents' => 12500000,
            'total_cents' => 12500000,
            'paid_cents' => 0,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-SEARCH-001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 12500000,
            'received_at' => now(),
        ]);
        $tenant->users()->create([
            'name' => 'Search Tenant Admin',
            'email' => 'search-admin@example.test',
            'status' => 'active',
            'profile' => ['role' => 'tenant_admin'],
            'password' => 'StrongPass123!',
            'password_set_at' => now(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.search.index', ['q' => 'search']))
            ->assertOk()
            ->assertSee('Global Search')
            ->assertSee('Nama, slug, domain')
            ->assertSee('Nomor invoice dan tenant')
            ->assertSee('Key, nama, deskripsi')
            ->assertSee('Reference, method, invoice')
            ->assertSee('Nama dan email tenant')
            ->assertSee('PT Searchable Nusantara')
            ->assertSee('searchable.saas.test')
            ->assertSee('INV-SEARCH-001')
            ->assertSee('Search DMS')
            ->assertSee('PAY-SEARCH-001')
            ->assertSee('Search Tenant Admin')
            ->assertSee('search-admin@example.test')
            ->assertSee(route('central.tenants.show', $tenant), false)
            ->assertSee(route('central.billing.invoices.show', $invoice), false)
            ->assertSee(route('central.modules.edit', $module), false);
    }

    public function test_tenant_detail_shows_tenant_portal_access_when_ready(): void
    {
        config(['tenancy.base_domain' => 'saas.kurmigo.id']);

        $tenant = Tenant::query()->create(['name' => 'PT Portal', 'slug' => 'pt-portal', 'status' => 'active']);
        $tenant->domains()->create(['host' => 'pt-portal.saas.kurmigo.id', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create(['key' => 'koperasi', 'name' => 'Koperasi', 'is_available' => true]);
        $assignment = $tenant->moduleAssignments()->create(['module_id' => $module->getKey(), 'is_enabled' => true, 'enabled_at' => now()]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);
        $tenant->users()->create([
            'name' => 'Tenant Admin',
            'email' => 'tenant-admin@example.test',
            'status' => 'active',
            'profile' => ['role' => 'tenant_admin'],
            'password' => 'StrongPass123!',
            'password_set_at' => now(),
            'password_must_be_changed' => true,
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Akses tenant')
            ->assertSee('Siap diakses')
            ->assertSee('pt-portal.saas.kurmigo.id/tenant/login')
            ->assertSee('portal-readiness-grid', false)
            ->assertSee('User tenant')
            ->assertSee('1 user aktif punya password siap.')
            ->assertSee('*.saas.kurmigo.id')
            ->assertSee('Buka portal tenant')
            ->assertSee('Domain ini mengikuti wildcard')
            ->assertSeeInOrder(['Modul tenant', 'Activity timeline']);
    }

    public function test_tenant_detail_shows_cross_function_activity_timeline(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Timeline', 'slug' => 'pt-timeline', 'status' => 'active']);
        $tenant->domains()->create(['host' => 'timeline.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS Timeline', 'is_available' => true]);
        $assignment = $tenant->moduleAssignments()->create(['module_id' => $module->getKey(), 'is_enabled' => true, 'enabled_at' => now()]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'timeline.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);
        $assignment->provisioningOperations()->create([
            'status' => 'succeeded',
            'message' => 'Provisioning completed',
            'started_at' => now()->subMinutes(8),
            'finished_at' => now()->subMinutes(7),
        ]);
        AuditLog::query()->create([
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.tenant.activated',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenant->getKey(),
            'new_values' => ['email' => 'timeline-admin@example.test'],
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-TIMELINE-001',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(14)->toDateString(),
            'subtotal_cents' => 30000000,
            'total_cents' => 30000000,
            'paid_cents' => 10000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-TIMELINE-001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 10000000,
            'received_at' => now(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Activity timeline')
            ->assertSee('central.tenant.activated')
            ->assertSee('timeline-admin@example.test')
            ->assertSee('DMS Timeline - succeeded')
            ->assertSee('Provisioning completed')
            ->assertSee('INV-TIMELINE-001 - issued')
            ->assertSee('Rp 300.000 total, Rp 200.000 outstanding')
            ->assertSee('PAY-TIMELINE-001')
            ->assertSee('Rp 100.000 via bank_transfer');
    }

    public function test_tenant_detail_requires_ready_user_before_portal_is_ready(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT No User', 'slug' => 'pt-no-user', 'status' => 'active']);
        $tenant->domains()->create(['host' => 'no-user.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create(['key' => 'dms', 'name' => 'DMS', 'is_available' => true]);
        $assignment = $tenant->moduleAssignments()->create(['module_id' => $module->getKey(), 'is_enabled' => true, 'enabled_at' => now()]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Belum siap')
            ->assertSee('User tenant')
            ->assertSee('Buat atau aktifkan user tenant dengan password sementara.')
            ->assertSee('Portal tenant belum siap')
            ->assertSee('Tambah user tenant')
            ->assertDontSee('Buka portal tenant');
    }

    public function test_security_page_shows_production_readiness_checklist(): void
    {
        $this->actingAs($this->centralAdmin())
            ->get(route('central.security.mfa'))
            ->assertOk()
            ->assertSee('Production security checklist')
            ->assertSee('Checklist ini read-only')
            ->assertSee('Application URL uses HTTPS')
            ->assertSee('Settings base domain configured')
            ->assertSee('Tenant domain pattern valid')
            ->assertSee('Runtime domain aligned with Settings')
            ->assertSee('Central administrators use MFA')
            ->assertSee('php8.3 artisan saas:production-readiness')
            ->assertSee('Multi-factor authentication');
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
