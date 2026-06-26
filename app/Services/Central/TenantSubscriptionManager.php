<?php

namespace App\Services\Central;

use App\Models\Central\BillingPlan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TenantSubscriptionManager
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function ensureForTenant(Tenant $tenant): Subscription
    {
        return DB::transaction(function () use ($tenant): Subscription {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->getKey());
            $plan = $this->planForTenant($tenant);
            $periodStart = Carbon::today();

            $subscription = Subscription::query()->firstOrCreate(
                ['tenant_id' => $tenant->getKey()],
                [
                    'billing_plan_id' => $plan->getKey(),
                    'status' => $tenant->isActive() ? 'active' : 'trialing',
                    'pricing_mode' => 'package',
                    'started_on' => $periodStart,
                    'current_period_starts_on' => $periodStart,
                    'current_period_ends_on' => $periodStart->copy()->endOfMonth(),
                    'metadata' => [
                        'segment' => $tenant->segment,
                        'billing_profile' => $tenant->billing_profile,
                        'source' => 'auto_sync',
                    ],
                ],
            );

            $oldValues = $subscription->only(['billing_plan_id', 'status', 'metadata']);

            $subscription->forceFill([
                'billing_plan_id' => $plan->getKey(),
                'status' => $tenant->isActive() ? 'active' : $subscription->status,
                'metadata' => array_merge($subscription->metadata ?? [], [
                    'segment' => $tenant->segment,
                    'billing_profile' => $tenant->billing_profile,
                    'source' => $subscription->wasRecentlyCreated ? 'auto_sync' : 'auto_reconcile',
                ]),
            ])->save();

            $this->audit->record(
                $subscription->wasRecentlyCreated
                    ? 'central.billing.subscription_created'
                    : 'central.billing.subscription_reconciled',
                $subscription,
                $oldValues,
                $subscription->only(['billing_plan_id', 'status', 'metadata']),
                $tenant,
            );

            return $subscription;
        });
    }

    private function planForTenant(Tenant $tenant): BillingPlan
    {
        $code = $tenant->segment === 'umkm' || $tenant->billing_profile === 'assisted_digitalization'
            ? 'umkm'
            : 'enterprise';

        return BillingPlan::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->firstOrFail();
    }
}
