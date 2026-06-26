<?php

namespace Tests\Feature\Central;

use App\Models\Central\BillingPlan;
use App\Models\Central\AuditLog;
use App\Models\Central\ChartAccount;
use App\Models\Central\Invoice;
use App\Models\Central\JournalEntry;
use App\Models\Central\Module;
use App\Models\Central\Payment;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Models\User;
use Database\Seeders\CentralFinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralFinanceStackTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_central_billing_finance_accounting_and_reporting(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Finance', 'slug' => 'pt-finance', 'status' => 'active']);
        $plan = BillingPlan::query()->create([
            'code' => 'growth',
            'name' => 'Growth',
            'billing_cycle' => 'monthly',
            'price_cents' => 150000000,
            'currency' => 'IDR',
        ]);
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'subscription_id' => $subscription->getKey(),
            'number' => 'INV-2026-0001',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 150000000,
            'total_cents' => 150000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-2026-0001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 50000000,
            'received_at' => now(),
        ]);
        ChartAccount::query()->create(['code' => '1100', 'name' => 'Cash in Bank', 'type' => 'asset']);

        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->get(route('central.billing.index'))
            ->assertOk()
            ->assertSee('Billing Central')
            ->assertSee('Growth')
            ->assertSee('INV-2026-0001')
            ->assertSee(route('central.billing.invoices.show', $invoice), false);

        $this->actingAs($admin)
            ->get(route('central.billing.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Rincian invoice')
            ->assertSee('INV-2026-0001')
            ->assertSee('PT Finance')
            ->assertSee('Status pembayaran')
            ->assertSee('PAY-2026-0001');

        $pdfResponse = $this->actingAs($admin)
            ->get(route('central.billing.invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-1.4', $pdfResponse->getContent());

        $this->actingAs($admin)
            ->get(route('central.finance.index'))
            ->assertOk()
            ->assertSee('Finance Central')
            ->assertSee('PAY-2026-0001')
            ->assertSee('Account receivable');

        $this->actingAs($admin)
            ->get(route('central.accounting.index'))
            ->assertOk()
            ->assertSee('Accounting / GL Central')
            ->assertSee('Cash in Bank');

        $this->actingAs($admin)
            ->get(route('central.reporting.index'))
            ->assertOk()
            ->assertSee('Reporting Central')
            ->assertSee('Module adoption')
            ->assertSee('Tenant status')
            ->assertSee('Collection report')
            ->assertSee('Invoice aging')
            ->assertSee('active');
    }

    public function test_operator_without_finance_permission_cannot_open_central_finance_stack(): void
    {
        $operator = User::factory()->create();
        $operator->forceFill([
            'is_central_admin' => true,
            'status' => 'active',
            'central_role' => 'operator',
            'central_permissions' => ['central.audit.view'],
        ])->save();

        $this->actingAs($operator)
            ->get(route('central.billing.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_manual_draft_invoice_from_subscription(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Draft', 'slug' => 'pt-draft', 'status' => 'active']);
        $plan = BillingPlan::query()->create([
            'code' => 'starter',
            'name' => 'Starter',
            'billing_cycle' => 'monthly',
            'price_cents' => 100000000,
            'currency' => 'IDR',
        ]);
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        $dms = Module::query()->create([
            'key' => 'dms',
            'name' => 'DMS',
            'is_available' => true,
            'default_price_cents' => 25000000,
        ]);
        $koperasi = Module::query()->create([
            'key' => 'koperasi',
            'name' => 'Koperasi',
            'is_available' => true,
            'default_price_cents' => 50000000,
        ]);
        $dmsAssignment = $tenant->moduleAssignments()->create([
            'module_id' => $dms->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
            'commissioning_price_cents' => 30000000,
            'monthly_price_cents' => 25000000,
            'monthly_billing_starts_on' => now()->startOfMonth()->toDateString(),
        ]);
        $koperasiAssignment = $tenant->moduleAssignments()->create([
            'module_id' => $koperasi->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
            'pricing_mode' => 'negotiated',
            'negotiated_price_cents' => 40000000,
            'commissioning_billing_status' => 'waived',
        ]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $dmsAssignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $dmsAssignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $koperasiAssignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant-koperasi.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $koperasiAssignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.subscriptions.invoices.store', $subscription))
            ->assertRedirect(route('central.billing.index'))
            ->assertSessionHas('status');

        $invoice = Invoice::query()->with('items')->firstOrFail();

        $this->assertSame('draft', $invoice->status);
        $this->assertSame($tenant->getKey(), $invoice->tenant_id);
        $this->assertSame(195000000, $invoice->total_cents);
        $this->assertCount(4, $invoice->items);
        $this->assertSame('consolidated', $invoice->metadata['billing_strategy']);
        $this->assertTrue($invoice->items->contains(fn ($item) => $item->metadata['component'] === 'commissioning'));
        $this->assertTrue($invoice->items->contains(fn ($item) => $item->metadata['component'] === 'monthly_module'));
        $this->assertDatabaseHas('tenant_modules', [
            'id' => $dmsAssignment->getKey(),
            'commissioning_billing_status' => 'billed',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.billing.invoice_drafted',
            'tenant_id' => $tenant->getKey(),
        ]);
    }

    public function test_manual_invoice_can_apply_tax_profile_snapshot(): void
    {
        config([
            'billing.tax.enabled' => true,
            'billing.tax.label' => 'PPN',
            'billing.tax.rate' => 0.11,
            'billing.legal_entity.name' => 'PT Kurmigo Legal',
            'billing.legal_entity.tax_id' => '12.345.678.9-000.000',
        ]);

        $tenant = Tenant::query()->create(['name' => 'PT Tax', 'slug' => 'pt-tax', 'status' => 'active']);
        $plan = BillingPlan::query()->create([
            'code' => 'enterprise',
            'name' => 'Enterprise',
            'billing_cycle' => 'monthly',
            'price_cents' => 100000000,
            'currency' => 'IDR',
        ]);
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.subscriptions.invoices.store', $subscription))
            ->assertRedirect(route('central.billing.index'));

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(100000000, $invoice->subtotal_cents);
        $this->assertSame(11000000, $invoice->tax_cents);
        $this->assertSame(111000000, $invoice->total_cents);
        $this->assertSame('PT Kurmigo Legal', $invoice->metadata['legal_entity']['name']);
        $this->assertSame('PPN', $invoice->metadata['tax']['label']);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.billing.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Perlakuan pajak')
            ->assertSee('Kena pajak standar')
            ->assertSee('PPN')
            ->assertSee('Rp 110.000');
    }

    public function test_non_taxable_individual_tenant_does_not_apply_tax_even_when_tax_enabled(): void
    {
        config([
            'billing.tax.enabled' => true,
            'billing.tax.label' => 'PPN',
            'billing.tax.rate' => 0.11,
        ]);

        $tenant = Tenant::query()->create([
            'name' => 'Budi Santoso',
            'slug' => 'budi-santoso',
            'status' => 'active',
            'customer_type' => 'individual',
            'tax_treatment' => 'non_taxable',
            'tax_identifier' => '3273010101010001',
        ]);
        $plan = BillingPlan::query()->create([
            'code' => 'umkm',
            'name' => 'UMKM',
            'billing_cycle' => 'monthly',
            'price_cents' => 100000000,
            'currency' => 'IDR',
        ]);
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.subscriptions.invoices.store', $subscription))
            ->assertRedirect(route('central.billing.index'));

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(0, $invoice->tax_cents);
        $this->assertSame(100000000, $invoice->total_cents);
        $this->assertFalse($invoice->metadata['tax']['enabled']);
        $this->assertSame('individual', $invoice->metadata['customer']['type']);
        $this->assertSame('non_taxable', $invoice->metadata['customer']['tax_treatment']);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.billing.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Perlakuan pajak')
            ->assertSee('Tidak kena pajak')
            ->assertSee('Perorangan')
            ->assertSee('3273010101010001');
    }

    public function test_non_pkp_customer_still_gets_tax_when_platform_tax_is_enabled(): void
    {
        config([
            'billing.tax.enabled' => true,
            'billing.tax.label' => 'PPN',
            'billing.tax.rate' => 0.11,
        ]);

        $tenant = Tenant::query()->create([
            'name' => 'CV Non PKP',
            'slug' => 'cv-non-pkp',
            'status' => 'active',
            'customer_type' => 'company',
            'tax_treatment' => 'non_pkp',
            'tax_identifier' => '09.876.543.2-111.000',
        ]);
        $plan = BillingPlan::query()->create([
            'code' => 'umkm',
            'name' => 'UMKM',
            'billing_cycle' => 'monthly',
            'price_cents' => 100000000,
            'currency' => 'IDR',
        ]);
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.subscriptions.invoices.store', $subscription))
            ->assertRedirect(route('central.billing.index'));

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(11000000, $invoice->tax_cents);
        $this->assertTrue($invoice->metadata['tax']['enabled']);
        $this->assertSame('non_pkp', $invoice->metadata['customer']['tax_treatment']);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.billing.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Customer non-PKP')
            ->assertSee('Rp 110.000');
    }

    public function test_admin_can_sync_active_tenant_subscriptions_to_matching_base_plan(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        $umkm = Tenant::query()->create([
            'name' => 'UMKM Jaya',
            'slug' => 'umkm-jaya',
            'status' => 'active',
            'segment' => 'umkm',
            'billing_profile' => 'assisted_digitalization',
        ]);
        $enterprise = Tenant::query()->create([
            'name' => 'PT Enterprise',
            'slug' => 'pt-enterprise',
            'status' => 'active',
            'segment' => 'enterprise',
            'billing_profile' => 'enterprise_standard',
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.subscriptions.sync'))
            ->assertRedirect(route('central.billing.index'))
            ->assertSessionHas('status');

        $this->assertSame(2, Subscription::query()->count());
        $this->assertSame('umkm', $umkm->fresh()->subscription->plan->code);
        $this->assertSame('enterprise', $enterprise->fresh()->subscription->plan->code);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.subscriptions.sync'))
            ->assertRedirect(route('central.billing.index'));

        $this->assertSame(2, Subscription::query()->count());
    }

    public function test_admin_can_record_invoice_payment_from_invoice_detail(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        $tenant = Tenant::query()->create(['name' => 'PT Paid', 'slug' => 'pt-paid', 'status' => 'active']);
        $plan = BillingPlan::query()->where('code', 'umkm')->firstOrFail();
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'subscription_id' => $subscription->getKey(),
            'number' => 'INV-2026-PAY1',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 150000000,
            'total_cents' => 150000000,
            'currency' => 'IDR',
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.invoices.payments.store', $invoice), [
                'amount' => '500.000',
                'method' => 'bank_transfer',
                'reference' => 'MUT-001',
                'received_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('central.billing.invoices.show', $invoice))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('central_payments', [
            'invoice_id' => $invoice->getKey(),
            'reference' => 'MUT-001',
            'status' => 'confirmed',
            'amount_cents' => 50000000,
        ]);
        $this->assertDatabaseHas('central_invoices', [
            'id' => $invoice->getKey(),
            'paid_cents' => 50000000,
            'status' => 'partial',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.billing.payment_recorded',
            'tenant_id' => $tenant->getKey(),
        ]);
        $this->assertDatabaseHas('central_journal_entries', [
            'source' => 'payment',
            'status' => 'posted',
            'memo' => 'Payment MUT-001 for invoice INV-2026-PAY1',
        ]);
        $this->assertDatabaseHas('central_journal_lines', [
            'tenant_id' => $tenant->getKey(),
            'debit_cents' => 50000000,
            'credit_cents' => 0,
        ]);
        $this->assertDatabaseHas('central_journal_lines', [
            'tenant_id' => $tenant->getKey(),
            'debit_cents' => 0,
            'credit_cents' => 50000000,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.accounting.payment_journal_posted',
            'tenant_id' => $tenant->getKey(),
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'tenant_id' => $tenant->getKey(),
            'category' => 'billing',
            'status' => 'unread',
            'title' => 'Pembayaran MUT-001 dicatat',
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.finance.index'))
            ->assertOk()
            ->assertSee('Cari payment')
            ->assertSee('INV-2026-PAY1')
            ->assertSee('partial')
            ->assertSee('33%');

        $this->actingAs($this->centralAdmin())
            ->get(route('central.reporting.index'))
            ->assertOk()
            ->assertSee('Collection report')
            ->assertSee('bank transfer')
            ->assertSee('Invoice aging')
            ->assertSee('partial');
    }

    public function test_payment_can_record_pph23_withholding_as_tax_credit(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        $tenant = Tenant::query()->create(['name' => 'PT Withholding', 'slug' => 'pt-withholding', 'status' => 'active']);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-2026-PPH23',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 45000000,
            'total_cents' => 45000000,
            'currency' => 'IDR',
        ]);

        $this->actingAs($this->centralAdmin())
            ->post(route('central.billing.invoices.payments.store', $invoice), [
                'amount' => '441.000',
                'withholding_tax' => '9.000',
                'withholding_tax_slip' => 'BUPOT-PPH23-001',
                'method' => 'bank_transfer',
                'reference' => 'MUT-PPH23-001',
                'received_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('central.billing.invoices.show', $invoice))
            ->assertSessionHas('status');

        $payment = Payment::query()->where('reference', 'MUT-PPH23-001')->firstOrFail();

        $this->assertSame(44100000, $payment->amount_cents);
        $this->assertSame(900000, $payment->withholdingTaxCents());
        $this->assertSame(45000000, $payment->settlementCents());
        $this->assertSame('BUPOT-PPH23-001', $payment->metadata['withholding_tax_slip']);
        $this->assertDatabaseHas('central_invoices', [
            'id' => $invoice->getKey(),
            'paid_cents' => 45000000,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('central_journal_lines', [
            'tenant_id' => $tenant->getKey(),
            'debit_cents' => 44100000,
            'credit_cents' => 0,
            'memo' => 'Cash received MUT-PPH23-001',
        ]);
        $this->assertDatabaseHas('central_journal_lines', [
            'tenant_id' => $tenant->getKey(),
            'debit_cents' => 900000,
            'credit_cents' => 0,
            'memo' => 'PPh 23 withholding credit MUT-PPH23-001',
        ]);
        $this->assertDatabaseHas('central_journal_lines', [
            'tenant_id' => $tenant->getKey(),
            'debit_cents' => 0,
            'credit_cents' => 45000000,
            'memo' => 'Settle receivable MUT-PPH23-001',
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.billing.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('PPh 23 dipotong')
            ->assertSee('Rp 9.000')
            ->assertSee('BUPOT-PPH23-001');

        $this->actingAs($this->centralAdmin())
            ->get(route('central.reporting.index'))
            ->assertOk()
            ->assertSee('PPh 23')
            ->assertSee('Rp 9.000');
    }

    public function test_invoice_lifecycle_requires_issue_before_payment_and_blocks_void_after_payment(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        $tenant = Tenant::query()->create(['name' => 'PT Lifecycle', 'slug' => 'pt-lifecycle', 'status' => 'active']);
        $plan = BillingPlan::query()->where('code', 'umkm')->firstOrFail();
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'subscription_id' => $subscription->getKey(),
            'number' => 'INV-2026-LIFE',
            'status' => 'draft',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'currency' => 'IDR',
        ]);

        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->from(route('central.billing.invoices.show', $invoice))
            ->post(route('central.billing.invoices.payments.store', $invoice), [
                'amount' => '100.000',
                'method' => 'bank_transfer',
                'reference' => 'PAY-DRAFT-BLOCKED',
            ])
            ->assertRedirect(route('central.billing.invoices.show', $invoice))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseMissing('central_payments', ['reference' => 'PAY-DRAFT-BLOCKED']);

        $this->actingAs($admin)
            ->put(route('central.billing.invoices.issue', $invoice))
            ->assertRedirect(route('central.billing.invoices.show', $invoice))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('central_invoices', [
            'id' => $invoice->getKey(),
            'status' => 'issued',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.billing.invoice_issued',
            'tenant_id' => $tenant->getKey(),
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'tenant_id' => $tenant->getKey(),
            'category' => 'billing',
            'title' => 'Invoice INV-2026-LIFE diterbitkan',
        ]);

        $this->actingAs($admin)
            ->post(route('central.billing.invoices.payments.store', $invoice), [
                'amount' => '100.000',
                'method' => 'bank_transfer',
                'reference' => 'PAY-LIFE-001',
            ])
            ->assertRedirect(route('central.billing.invoices.show', $invoice));

        $this->actingAs($admin)
            ->from(route('central.billing.invoices.show', $invoice))
            ->put(route('central.billing.invoices.void', $invoice))
            ->assertRedirect(route('central.billing.invoices.show', $invoice))
            ->assertSessionHasErrors('invoice');

        $this->assertDatabaseHas('central_invoices', [
            'id' => $invoice->getKey(),
            'status' => 'partial',
        ]);
    }

    public function test_finance_index_can_filter_payment_and_receivable_lists(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Finance Filter', 'slug' => 'pt-finance-filter', 'status' => 'active']);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-FIN-FILTER',
            'status' => 'partial',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 25000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-FIN-FILTER',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 25000000,
            'received_at' => now(),
        ]);

        Tenant::query()->create(['name' => 'Other Finance', 'slug' => 'other-finance', 'status' => 'active']);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.finance.index', [
                'payment_q' => 'PAY-FIN',
                'payment_status' => 'confirmed',
                'payment_method' => 'bank_transfer',
                'payments_per_page' => 25,
                'receivable_q' => 'INV-FIN',
                'receivable_status' => 'partial',
                'receivables_per_page' => 25,
            ]))
            ->assertOk()
            ->assertSee('1 payment ditemukan')
            ->assertSee('1 piutang ditemukan')
            ->assertSee('25 data')
            ->assertSee('PAY-FIN-FILTER')
            ->assertSee('INV-FIN-FILTER')
            ->assertSee('PT Finance Filter')
            ->assertDontSee('Other Finance');
    }

    public function test_finance_search_treats_wildcards_as_literal_text(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Literal Finance', 'slug' => 'pt-literal-finance', 'status' => 'active']);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-LITERAL-001',
            'status' => 'partial',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 25000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-LITERAL-001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 25000000,
            'currency' => 'IDR',
            'received_at' => now(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.finance.index', [
                'payment_q' => '%',
                'receivable_q' => '_',
            ]))
            ->assertOk()
            ->assertSee('0 payment ditemukan')
            ->assertSee('0 piutang ditemukan')
            ->assertDontSee('PAY-LITERAL-001')
            ->assertDontSee('INV-LITERAL-001');
    }

    public function test_admin_can_export_filtered_finance_payment_and_receivable_csv(): void
    {
        $tenant = Tenant::query()->create(['name' => '=Finance Export', 'slug' => 'finance-export', 'status' => 'active']);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => '=INV-FIN-EXPORT',
            'status' => 'partial',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 25000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => '=PAY-FIN-EXPORT',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 25000000,
            'received_at' => now(),
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'reference' => 'PAY-OTHER-EXPORT',
            'status' => 'pending',
            'method' => 'cash',
            'amount_cents' => 1000000,
        ]);

        $paymentResponse = $this->actingAs($this->centralAdmin())
            ->get(route('central.finance.payments.export', [
                'payment_q' => 'FIN',
                'payment_status' => 'confirmed',
                'payment_method' => 'bank_transfer',
            ]));

        $paymentResponse->assertOk()->assertDownload();
        $paymentContent = $paymentResponse->streamedContent();
        $this->assertStringContainsString("'=PAY-FIN-EXPORT", $paymentContent);
        $this->assertStringContainsString("'=Finance Export", $paymentContent);
        $this->assertStringContainsString(',250000,', $paymentContent);
        $this->assertStringNotContainsString('PAY-OTHER-EXPORT', $paymentContent);

        $receivableResponse = $this->actingAs($this->centralAdmin())
            ->get(route('central.finance.receivables.export', [
                'receivable_q' => 'FIN',
                'receivable_status' => 'partial',
            ]));

        $receivableResponse->assertOk()->assertDownload();
        $receivableContent = $receivableResponse->streamedContent();
        $this->assertStringContainsString("'=INV-FIN-EXPORT", $receivableContent);
        $this->assertStringContainsString(',750000,', $receivableContent);
        $this->assertStringContainsString(',25,', $receivableContent);
    }

    public function test_accounting_index_can_filter_accounts_and_journals(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        JournalEntry::query()->create([
            'number' => 'JE-FILTER-001',
            'posted_on' => now()->toDateString(),
            'source' => 'payment',
            'memo' => 'Payment journal filter',
            'status' => 'posted',
        ]);
        JournalEntry::query()->create([
            'number' => 'JE-OTHER-001',
            'posted_on' => now()->toDateString(),
            'source' => 'manual',
            'memo' => 'Manual journal',
            'status' => 'draft',
        ])->lines()->create([
            'chart_account_id' => ChartAccount::query()->firstOrFail()->getKey(),
            'debit_cents' => 100000000,
            'credit_cents' => 0,
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.accounting.index', [
                'account_q' => 'Cash',
                'account_type' => 'asset',
                'accounts_per_page' => 25,
                'journal_q' => 'FILTER',
                'journal_status' => 'posted',
                'journal_source' => 'payment',
                'journals_per_page' => 25,
            ]))
            ->assertOk()
            ->assertSee('Cari akun')
            ->assertSee('1 akun ditemukan')
            ->assertSee('1 jurnal ditemukan')
            ->assertSee('Journal tidak balance')
            ->assertSee('Butuh cek')
            ->assertSee('25 data')
            ->assertSee('Cash in Bank')
            ->assertSee('JE-FILTER-001')
            ->assertDontSee('Platform Operating Expense')
            ->assertDontSee('JE-OTHER-001');
    }

    public function test_accounting_search_treats_wildcards_as_literal_text(): void
    {
        ChartAccount::query()->create(['code' => '1101', 'name' => 'Literal Cash', 'type' => 'asset']);
        JournalEntry::query()->create([
            'number' => 'JE-LITERAL-001',
            'posted_on' => now()->toDateString(),
            'source' => 'manual',
            'memo' => 'Literal journal',
            'status' => 'posted',
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.accounting.index', [
                'account_q' => '%',
                'journal_q' => '_',
            ]))
            ->assertOk()
            ->assertSee('0 akun ditemukan')
            ->assertSee('0 jurnal ditemukan')
            ->assertDontSee('Literal Cash')
            ->assertDontSee('JE-LITERAL-001');
    }

    public function test_admin_can_export_filtered_accounting_csv(): void
    {
        $cash = ChartAccount::query()->create(['code' => '=1100', 'name' => '=Cash Bank', 'type' => 'asset']);
        ChartAccount::query()->create(['code' => '4100', 'name' => 'Revenue', 'type' => 'income']);
        $journal = JournalEntry::query()->create([
            'number' => '=JE-EXPORT-001',
            'posted_on' => now()->toDateString(),
            'source' => 'payment',
            'memo' => '=Payment journal',
            'status' => 'posted',
        ]);
        $journal->lines()->create([
            'chart_account_id' => $cash->getKey(),
            'debit_cents' => 100000000,
            'credit_cents' => 0,
        ]);
        $journal->lines()->create([
            'chart_account_id' => $cash->getKey(),
            'debit_cents' => 0,
            'credit_cents' => 100000000,
        ]);
        JournalEntry::query()->create([
            'number' => 'JE-OTHER-EXPORT',
            'posted_on' => now()->toDateString(),
            'source' => 'manual',
            'memo' => 'Other journal',
            'status' => 'draft',
        ]);

        $accountResponse = $this->actingAs($this->centralAdmin())
            ->get(route('central.accounting.accounts.export', [
                'account_q' => 'Cash',
                'account_type' => 'asset',
            ]));

        $accountResponse->assertOk()->assertDownload();
        $accountContent = $accountResponse->streamedContent();
        $this->assertStringContainsString("'=1100", $accountContent);
        $this->assertStringContainsString("'=Cash Bank", $accountContent);
        $this->assertStringNotContainsString('Revenue', $accountContent);

        $journalResponse = $this->actingAs($this->centralAdmin())
            ->get(route('central.accounting.journals.export', [
                'journal_q' => 'EXPORT',
                'journal_status' => 'posted',
                'journal_source' => 'payment',
            ]));

        $journalResponse->assertOk()->assertDownload();
        $journalContent = $journalResponse->streamedContent();
        $this->assertStringContainsString("'=JE-EXPORT-001", $journalContent);
        $this->assertStringContainsString("'=Payment journal", $journalContent);
        $this->assertStringContainsString(',1000000,1000000,yes', $journalContent);
        $this->assertStringNotContainsString('JE-OTHER-EXPORT', $journalContent);
    }

    public function test_admin_can_export_reporting_summary_csv(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Report', 'slug' => 'pt-report', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'dms', 'name' => '=DMS Report', 'is_available' => true]);
        $tenant->moduleAssignments()->create([
            'module_id' => $module->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-REPORT-001',
            'status' => 'partial',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->subDays(3)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 25000000,
            'currency' => 'IDR',
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-REPORT-001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 25000000,
            'received_at' => now(),
        ]);
        Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-TAX-REPORT',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'tax_cents' => 11000000,
            'total_cents' => 111000000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'standard'],
                'tax' => ['label' => 'PPN', 'enabled' => true, 'rate' => 0.11],
            ],
        ]);
        Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-NON-TAX-REPORT',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 50000000,
            'tax_cents' => 0,
            'total_cents' => 50000000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'non_taxable'],
                'tax' => ['label' => 'PPN', 'enabled' => false, 'rate' => 0],
            ],
        ]);
        Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-NON-PKP-REPORT',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 75000000,
            'tax_cents' => 8250000,
            'total_cents' => 83250000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'non_pkp'],
                'tax' => ['label' => 'PPN', 'enabled' => true, 'rate' => 0.11],
            ],
        ]);
        $journal = JournalEntry::query()->create([
            'number' => 'JE-REPORT-001',
            'posted_on' => now()->toDateString(),
            'source' => 'payment',
            'status' => 'posted',
        ]);
        $account = ChartAccount::query()->create(['code' => '1199', 'name' => 'Suspense Account', 'type' => 'asset']);
        $journal->lines()->create([
            'chart_account_id' => $account->getKey(),
            'debit_cents' => 100000000,
            'credit_cents' => 0,
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.reporting.index', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->endOfMonth()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Rekap pajak invoice')
            ->assertSee('Journal tidak balance')
            ->assertSee('Butuh cek')
            ->assertSee('DPP kena pajak')
            ->assertSee('Customer non-PKP')
            ->assertSee('Tidak kena pajak');

        $response = $this->actingAs($this->centralAdmin())
            ->get(route('central.reporting.export', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->endOfMonth()->toDateString(),
                'payment_status' => ' confirmed ',
                'payment_method' => ' bank_transfer ',
            ]));

        $response->assertOk()->assertDownload();
        $content = $response->streamedContent();

        $this->assertStringContainsString('module_adoption', $content);
        $this->assertStringContainsString("'=DMS Report", $content);
        $this->assertStringContainsString('collection,bank_transfer,confirmed,1,250000', $content);
        $this->assertStringContainsString('tax_recap', $content);
        $this->assertStringContainsString('unbalanced_journal_count,1', $content);
        $this->assertStringContainsString('standard,PPN', $content);
        $this->assertStringContainsString('non_pkp,PPN', $content);
        $this->assertStringContainsString('non_taxable,PPN', $content);
        $this->assertStringContainsString('invoice_aging', $content);
        $this->assertStringContainsString('750000', $content);
    }

    public function test_invoice_payment_rejects_amount_above_outstanding(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        $tenant = Tenant::query()->create(['name' => 'PT Overpay', 'slug' => 'pt-overpay', 'status' => 'active']);
        $plan = BillingPlan::query()->where('code', 'umkm')->firstOrFail();
        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->getKey(),
            'billing_plan_id' => $plan->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'subscription_id' => $subscription->getKey(),
            'number' => 'INV-2026-OVERPAY',
            'status' => 'partial',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 75000000,
            'currency' => 'IDR',
        ]);

        $this->actingAs($this->centralAdmin())
            ->from(route('central.billing.invoices.show', $invoice))
            ->post(route('central.billing.invoices.payments.store', $invoice), [
                'amount' => '500.000',
                'method' => 'bank_transfer',
                'reference' => 'MUT-OVERPAY',
            ])
            ->assertRedirect(route('central.billing.invoices.show', $invoice))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseMissing('central_payments', ['reference' => 'MUT-OVERPAY']);
        $this->assertDatabaseHas('central_invoices', [
            'id' => $invoice->getKey(),
            'paid_cents' => 75000000,
            'status' => 'partial',
        ]);
    }

    public function test_billing_index_can_filter_subscription_and_invoice_lists(): void
    {
        $this->seed(CentralFinanceSeeder::class);

        $umkm = BillingPlan::query()->where('code', 'umkm')->firstOrFail();
        $enterprise = BillingPlan::query()->where('code', 'enterprise')->firstOrFail();
        $alpha = Tenant::query()->create(['name' => 'Alpha Billing', 'slug' => 'alpha-billing', 'status' => 'active']);
        $beta = Tenant::query()->create(['name' => 'Beta Billing', 'slug' => 'beta-billing', 'status' => 'active']);

        Subscription::query()->create([
            'tenant_id' => $alpha->getKey(),
            'billing_plan_id' => $umkm->getKey(),
            'status' => 'active',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        Subscription::query()->create([
            'tenant_id' => $beta->getKey(),
            'billing_plan_id' => $enterprise->getKey(),
            'status' => 'trialing',
            'started_on' => now()->toDateString(),
            'current_period_starts_on' => now()->startOfMonth()->toDateString(),
            'current_period_ends_on' => now()->endOfMonth()->toDateString(),
        ]);
        Invoice::query()->create([
            'tenant_id' => $alpha->getKey(),
            'number' => 'INV-ALPHA-001',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'currency' => 'IDR',
        ]);
        Invoice::query()->create([
            'tenant_id' => $beta->getKey(),
            'number' => 'INV-BETA-001',
            'status' => 'paid',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 100000000,
            'currency' => 'IDR',
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.billing.index', [
                'subscription_q' => 'alpha',
                'subscription_status' => 'active',
                'subscriptions_per_page' => 25,
                'invoice_status' => 'issued',
                'invoice_q' => 'alpha',
                'invoices_per_page' => 25,
            ]))
            ->assertOk()
            ->assertSee('Cari tenant')
            ->assertSee('1 subscription ditemukan')
            ->assertSee('1 invoice ditemukan')
            ->assertSee('25 data')
            ->assertSee('Draft invoice')
            ->assertSee('Alpha Billing')
            ->assertSee('INV-ALPHA-001')
            ->assertDontSee('Beta Billing')
            ->assertDontSee('INV-BETA-001');
    }

    public function test_admin_can_export_filtered_invoice_csv(): void
    {
        $alpha = Tenant::query()->create(['name' => '=Alpha Billing', 'slug' => 'alpha-billing', 'status' => 'active']);
        $beta = Tenant::query()->create(['name' => 'Beta Billing', 'slug' => 'beta-billing', 'status' => 'active']);

        Invoice::query()->create([
            'tenant_id' => $alpha->getKey(),
            'number' => '=INV-ALPHA-EXPORT',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'currency' => 'IDR',
        ]);
        Invoice::query()->create([
            'tenant_id' => $beta->getKey(),
            'number' => 'INV-BETA-EXPORT',
            'status' => 'paid',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'total_cents' => 100000000,
            'paid_cents' => 100000000,
            'currency' => 'IDR',
        ]);

        $response = $this->actingAs($this->centralAdmin())
            ->get(route('central.billing.invoices.export', [
                'invoice_q' => 'alpha',
                'invoice_status' => 'issued',
            ]));

        $response->assertOk()->assertDownload();
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=INV-ALPHA-EXPORT", $content);
        $this->assertStringContainsString("'=Alpha Billing", $content);
        $this->assertStringContainsString(',1000000,', $content);
        $this->assertStringNotContainsString('INV-BETA-EXPORT', $content);
    }

    public function test_central_finance_seeder_is_idempotent(): void
    {
        $this->seed(CentralFinanceSeeder::class);
        $this->seed(CentralFinanceSeeder::class);

        $this->assertSame(2, BillingPlan::query()->where('is_active', true)->count());
        $this->assertSame(7, ChartAccount::query()->count());
        $this->assertDatabaseHas('central_billing_plans', ['code' => 'umkm', 'is_active' => true]);
        $this->assertDatabaseHas('central_billing_plans', ['code' => 'enterprise', 'is_active' => true]);
        $this->assertDatabaseHas('central_chart_accounts', ['code' => '4100']);
        $this->assertDatabaseHas('central_chart_accounts', ['code' => '1210']);
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
