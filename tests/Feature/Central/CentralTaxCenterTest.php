<?php

namespace Tests\Feature\Central;

use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralTaxCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_export_tax_center(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Tax Center', 'slug' => 'pt-tax-center', 'status' => 'active']);
        $otherTenant = Tenant::query()->create(['name' => 'PT Other Tax', 'slug' => 'pt-other-tax', 'status' => 'active']);

        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-TAX-CENTER-001',
            'status' => 'paid',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 100000000,
            'tax_cents' => 11000000,
            'total_cents' => 111000000,
            'paid_cents' => 111000000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'standard'],
                'tax' => ['label' => 'PPN', 'enabled' => true, 'rate' => 0.11],
            ],
        ]);
        Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-TAX-CENTER-NONPKP',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 50000000,
            'tax_cents' => 5500000,
            'total_cents' => 55500000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'non_pkp'],
                'tax' => ['label' => 'PPN', 'enabled' => true, 'rate' => 0.11],
            ],
        ]);
        Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-TAX-CENTER-NONTAX',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 25000000,
            'tax_cents' => 0,
            'total_cents' => 25000000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'non_taxable'],
                'tax' => ['label' => 'PPN', 'enabled' => false, 'rate' => 0],
            ],
        ]);
        Invoice::query()->create([
            'tenant_id' => $otherTenant->getKey(),
            'number' => 'INV-OTHER-TAX-CENTER',
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'subtotal_cents' => 1000000,
            'tax_cents' => 110000,
            'total_cents' => 1110000,
            'currency' => 'IDR',
            'metadata' => [
                'customer' => ['tax_treatment' => 'standard'],
                'tax' => ['label' => 'PPN', 'enabled' => true, 'rate' => 0.11],
            ],
        ]);
        Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'invoice_id' => $invoice->getKey(),
            'reference' => 'PAY-TAX-CENTER-001',
            'status' => 'confirmed',
            'method' => 'bank_transfer',
            'amount_cents' => 108780000,
            'currency' => 'IDR',
            'received_at' => now(),
            'metadata' => [
                'withholding_tax_type' => 'pph23',
                'withholding_tax_cents' => 2220000,
                'withholding_tax_slip' => 'BUPOT-TAX-001',
                'settlement_cents' => 111000000,
            ],
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.tax-center.index', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->endOfMonth()->toDateString(),
                'tenant_id' => $tenant->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Tax Center')
            ->assertSee('Rekap perlakuan pajak')
            ->assertSee('Customer non-PKP')
            ->assertSee('Tidak kena pajak')
            ->assertSee('PPh 23 / Bukti potong')
            ->assertSee('BUPOT-TAX-001')
            ->assertSee('Rp 165.000')
            ->assertSee('Rp 22.200')
            ->assertDontSee('INV-OTHER-TAX-CENTER');

        $response = $this->actingAs($this->centralAdmin())
            ->get(route('central.tax-center.export', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->endOfMonth()->toDateString(),
                'tenant_id' => $tenant->getKey(),
            ]));

        $response->assertOk()->assertDownload();
        $content = $response->streamedContent();

        $this->assertStringContainsString('ppn_recap', $content);
        $this->assertStringContainsString('invoice_tax,INV-TAX-CENTER-001', $content);
        $this->assertStringContainsString('pph23_withholding,PAY-TAX-CENTER-001', $content);
        $this->assertStringContainsString('BUPOT-TAX-001', $content);
        $this->assertStringNotContainsString('INV-OTHER-TAX-CENTER', $content);
    }

    private function centralAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'is_central_admin' => true,
            'central_role' => 'super_admin',
            'status' => 'active',
        ])->save();

        return $user;
    }
}
