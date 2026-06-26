<?php

namespace App\Services\Central;

use App\Models\Central\Invoice;
use App\Models\Central\TenantModule;
use App\Models\Central\Subscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManualInvoiceIssuer
{
    public function __construct(private readonly CentralSettings $settings) {}

    public function issueDraft(Subscription $subscription): Invoice
    {
        $subscription->loadMissing(['tenant.moduleAssignments.module', 'plan']);
        $plan = $subscription->plan;

        if ($plan === null) {
            throw ValidationException::withMessages(['subscription' => 'Subscription belum memiliki billing plan.']);
        }

        if (! $plan->is_active) {
            throw ValidationException::withMessages(['subscription' => 'Billing plan subscription sedang nonaktif.']);
        }

        if (! in_array($subscription->status, ['active', 'trialing'], true)) {
            throw ValidationException::withMessages(['subscription' => 'Hanya subscription active/trialing yang dapat dibuat invoice.']);
        }

        return DB::transaction(function () use ($subscription, $plan): Invoice {
            $billingSettings = $this->settings->billing();
            $taxSettings = $billingSettings['tax'];
            $invoiceSettings = $billingSettings['invoice'];
            $number = $this->nextInvoiceNumber();
            $baseAmount = $subscription->basePriceCents();
            $moduleAssignments = $this->billableModuleAssignments($subscription);
            $commissioningAssignments = $this->commissioningAssignments($moduleAssignments);
            $monthlyAssignments = $this->monthlyAssignments($subscription, $moduleAssignments);
            $commissioningAmount = (int) $commissioningAssignments->sum('commissioning_price_cents');
            $monthlyAmount = (int) $monthlyAssignments->sum(fn (TenantModule $assignment) => $assignment->billablePriceCents());
            $amount = $baseAmount + $commissioningAmount + $monthlyAmount;
            $tenantTaxTreatment = (string) ($subscription->tenant->tax_treatment ?? 'standard');
            $taxEnabled = (bool) ($taxSettings['enabled'] ?? false) && in_array($tenantTaxTreatment, ['standard', 'non_pkp'], true);
            $taxRate = $taxEnabled ? (float) ($taxSettings['rate'] ?? 0) : 0.0;
            $taxAmount = $taxRate > 0 ? (int) round($amount * $taxRate) : 0;
            $totalAmount = $amount + $taxAmount;

            $invoice = Invoice::query()->create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->getKey(),
                'number' => $number,
                'status' => 'draft',
                'issued_on' => now()->toDateString(),
                'due_on' => now()->addDays((int) ($invoiceSettings['due_days'] ?? 14))->toDateString(),
                'subtotal_cents' => $amount,
                'discount_cents' => 0,
                'tax_cents' => $taxAmount,
                'total_cents' => $totalAmount,
                'paid_cents' => 0,
                'currency' => $plan->currency,
                'metadata' => [
                    'source' => 'manual_subscription_invoice',
                    'pricing_mode' => $subscription->pricing_mode,
                    'billing_strategy' => 'consolidated',
                    'tenant_segment' => $subscription->tenant->segment,
                    'billing_profile' => $subscription->tenant->billing_profile,
                    'customer' => [
                        'type' => $subscription->tenant->customer_type ?? 'company',
                        'tax_treatment' => $tenantTaxTreatment,
                        'tax_identifier' => $subscription->tenant->tax_identifier,
                        'billing_address' => $subscription->tenant->billing_address,
                    ],
                    'billing_cycle' => $plan->billing_cycle,
                    'period_start' => $subscription->current_period_starts_on?->toDateString(),
                    'period_end' => $subscription->current_period_ends_on?->toDateString(),
                    'contract_number' => $subscription->contract_number,
                    'legal_entity' => $billingSettings['legal_entity'],
                    'bank_account' => $billingSettings['bank_account'],
                    'invoice' => [
                        'prefix' => $invoiceSettings['prefix'] ?? 'INV',
                        'due_days' => (int) ($invoiceSettings['due_days'] ?? 14),
                        'notes' => $invoiceSettings['notes'] ?? null,
                    ],
                    'tax' => [
                        'enabled' => $taxEnabled,
                        'label' => $taxSettings['label'] ?? 'PPN',
                        'rate' => $taxRate,
                        'amount_cents' => $taxAmount,
                    ],
                ],
            ]);

            if ($baseAmount > 0) {
                $invoice->items()->create([
                    'description' => $subscription->pricing_mode === 'flat'
                        ? "Flat contract {$plan->name}"
                        : "{$plan->name} subscription",
                    'quantity' => 1,
                    'unit_amount_cents' => $baseAmount,
                    'amount_cents' => $baseAmount,
                    'metadata' => [
                        'component' => 'base_subscription',
                        'plan_code' => $plan->code,
                        'subscription_id' => $subscription->getKey(),
                        'pricing_mode' => $subscription->pricing_mode,
                    ],
                ]);
            }

            foreach ($commissioningAssignments as $assignment) {
                $invoice->items()->create([
                    'module_id' => $assignment->module_id,
                    'description' => "{$assignment->module->name} commissioning",
                    'quantity' => 1,
                    'unit_amount_cents' => (int) $assignment->commissioning_price_cents,
                    'amount_cents' => (int) $assignment->commissioning_price_cents,
                    'metadata' => [
                        'component' => 'commissioning',
                        'tenant_module_id' => $assignment->getKey(),
                        'module_key' => $assignment->module->key,
                        'commissioning_billing_status' => $assignment->commissioning_billing_status,
                    ],
                ]);

                $assignment->forceFill(['commissioning_billing_status' => 'billed'])->save();
            }

            foreach ($monthlyAssignments as $assignment) {
                $modulePrice = $assignment->billablePriceCents();

                if ($modulePrice <= 0) {
                    continue;
                }

                $invoice->items()->create([
                    'module_id' => $assignment->module_id,
                    'description' => "{$assignment->module->name} module add-on",
                    'quantity' => 1,
                    'unit_amount_cents' => $modulePrice,
                    'amount_cents' => $modulePrice,
                    'metadata' => [
                        'component' => 'monthly_module',
                        'tenant_module_id' => $assignment->getKey(),
                        'module_key' => $assignment->module->key,
                        'pricing_mode' => $assignment->pricing_mode,
                    ],
                ]);

                $assignment->forceFill(['last_monthly_billed_on' => now()->toDateString()])->save();
            }

            return $invoice->load(['tenant', 'items']);
        });
    }

    private function billableModuleAssignments(Subscription $subscription): Collection
    {
        if ($subscription->pricing_mode === 'flat') {
            return collect();
        }

        return $subscription->tenant->moduleAssignments
            ->filter(fn (TenantModule $assignment) => $assignment->is_enabled && $assignment->disabled_at === null);
    }

    private function commissioningAssignments(Collection $assignments): Collection
    {
        return $assignments->filter(fn (TenantModule $assignment) => $assignment->commissioning_billing_status === 'pending'
            && (int) $assignment->commissioning_price_cents > 0);
    }

    private function monthlyAssignments(Subscription $subscription, Collection $assignments): Collection
    {
        $periodStart = ($subscription->current_period_starts_on ?? now()->startOfMonth())->startOfMonth();
        $periodEnd = $subscription->current_period_ends_on ?? now()->endOfMonth();

        return $assignments->filter(function (TenantModule $assignment) use ($periodStart, $periodEnd): bool {
            if ($assignment->monthly_billing_starts_on !== null && $assignment->monthly_billing_starts_on->gt($periodEnd)) {
                return false;
            }

            return $assignment->last_monthly_billed_on === null
                || $assignment->last_monthly_billed_on->lt($periodStart);
        });
    }

    private function nextInvoiceNumber(): string
    {
        $prefixCode = (string) ($this->settings->invoice()['prefix'] ?? 'INV');
        $prefix = $prefixCode.'-'.now()->format('Ym').'-';
        $latest = Invoice::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $sequence = $latest ? ((int) substr((string) $latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
