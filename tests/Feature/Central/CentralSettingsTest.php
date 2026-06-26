<?php

namespace Tests\Feature\Central;

use App\Models\Central\BillingPlan;
use App\Models\Central\CentralSetting;
use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_update_billing_settings_and_invoice_uses_snapshot(): void
    {
        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->get(route('central.settings.index'))
            ->assertOk()
            ->assertSee('Settings Central')
            ->assertSee('Legal entity')
            ->assertSee('Perpajakan');

        $this->actingAs($admin)
            ->put(route('central.settings.update'), [
                'legal_entity' => [
                    'name' => 'PT Legal SaaS',
                    'tax_id' => '12.345.678.9-000.000',
                    'address' => 'Jl. Digital No. 1',
                ],
                'tax' => [
                    'enabled' => '1',
                    'label' => 'PPN',
                    'rate_percent' => '11',
                ],
                'invoice' => [
                    'prefix' => 'USU',
                    'due_days' => '21',
                    'notes' => 'Transfer ke rekening resmi perusahaan.',
                ],
                'bank_account' => [
                    'bank_name' => 'BCA',
                    'account_number' => '1234567890',
                    'account_name' => 'PT Legal SaaS',
                ],
                'platform' => [
                    'base_domain' => 'saas.kurmigo.id',
                    'tenant_domain_pattern' => '{tenant}.saas.kurmigo.id',
                ],
            ])
            ->assertRedirect(route('central.settings.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('central_settings', ['key' => 'billing']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'central.settings.billing_updated']);

        $tenant = Tenant::query()->create(['name' => 'PT Snapshot', 'slug' => 'pt-snapshot', 'status' => 'active']);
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

        $this->actingAs($admin)
            ->post(route('central.billing.subscriptions.invoices.store', $subscription))
            ->assertRedirect(route('central.billing.index'));

        $invoice = Invoice::query()->firstOrFail();

        $this->assertStringStartsWith('USU-', $invoice->number);
        $this->assertSame(11000000, $invoice->tax_cents);
        $this->assertSame('PT Legal SaaS', $invoice->metadata['legal_entity']['name']);
        $this->assertSame('BCA', $invoice->metadata['bank_account']['bank_name']);
        $this->assertSame(21, $invoice->metadata['invoice']['due_days']);
    }

    public function test_operator_without_settings_permission_cannot_manage_settings(): void
    {
        $operator = User::factory()->create();
        $operator->forceFill([
            'is_central_admin' => true,
            'central_role' => 'operator',
            'central_permissions' => ['central.billing.view'],
            'status' => 'active',
        ])->save();

        $this->actingAs($operator)
            ->get(route('central.settings.index'))
            ->assertForbidden();
    }

    public function test_tenant_domain_pattern_must_include_tenant_placeholder(): void
    {
        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->from(route('central.settings.index'))
            ->put(route('central.settings.update'), [
                'legal_entity' => [
                    'name' => 'PT Legal SaaS',
                    'tax_id' => '12.345.678.9-000.000',
                    'address' => 'Jl. Digital No. 1',
                ],
                'tax' => [
                    'enabled' => '1',
                    'label' => 'PPN',
                    'rate_percent' => '11',
                ],
                'invoice' => [
                    'prefix' => 'INV',
                    'due_days' => '14',
                    'notes' => null,
                ],
                'bank_account' => [
                    'bank_name' => 'BCA',
                    'account_number' => '1234567890',
                    'account_name' => 'PT Legal SaaS',
                ],
                'platform' => [
                    'base_domain' => 'saas.kurmigo.id',
                    'tenant_domain_pattern' => 'saas.kurmigo.id',
                ],
            ])
            ->assertRedirect(route('central.settings.index'))
            ->assertSessionHasErrors('platform.tenant_domain_pattern');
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
