<?php

namespace App\Services\Central;

use App\Models\Central\Tenant;
use App\Models\Central\TenantDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantLifecycleManager
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly TenantSubscriptionManager $subscriptions,
    ) {}

    public function verifyDomain(Tenant $tenant, TenantDomain $domain): TenantDomain
    {
        return DB::transaction(function () use ($tenant, $domain): TenantDomain {
            $domain = TenantDomain::query()
                ->whereKey($domain->getKey())
                ->where('tenant_id', $tenant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $domain->only(['verified_at']);

            if ($domain->verified_at === null) {
                $domain->forceFill(['verified_at' => now()])->save();
            }

            $this->audit->record(
                'central.tenant_domain.verified',
                $domain,
                $oldValues,
                $domain->only(['verified_at']),
                $tenant,
            );

            return $domain;
        });
    }

    public function setStatus(Tenant $tenant, string $status): Tenant
    {
        return DB::transaction(function () use ($tenant, $status): Tenant {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->getKey());
            $oldValues = $tenant->only(['status', 'activated_at', 'suspended_at']);

            if ($status === 'active') {
                $hasVerifiedDomain = $tenant->domains()
                    ->whereNotNull('verified_at')
                    ->exists();

                if (! $hasVerifiedDomain) {
                    throw ValidationException::withMessages([
                        'status' => 'Tenant belum dapat diaktifkan sebelum minimal satu domain diverifikasi.',
                    ]);
                }

                $enabledModules = $tenant->moduleAssignments()
                    ->where('is_enabled', true)
                    ->with(['databaseConnection', 'storage'])
                    ->get();

                if ($enabledModules->isEmpty()) {
                    throw ValidationException::withMessages([
                        'status' => 'Aktifkan minimal satu modul sebelum mengaktifkan tenant.',
                    ]);
                }

                $hasIncompleteModule = $enabledModules->contains(
                    fn ($assignment): bool => ! $assignment->databaseConnection?->provisioned_at
                        || ! $assignment->storage?->isReady(),
                );

                if ($hasIncompleteModule) {
                    throw ValidationException::withMessages([
                        'status' => 'Selesaikan provisioning seluruh modul yang aktif sebelum mengaktifkan tenant.',
                    ]);
                }

                $tenant->forceFill([
                    'status' => 'active',
                    'activated_at' => $tenant->activated_at ?? now(),
                    'suspended_at' => null,
                ])->save();

                $this->subscriptions->ensureForTenant($tenant);
            }

            if ($status === 'suspended') {
                $tenant->forceFill([
                    'status' => 'suspended',
                    'suspended_at' => now(),
                ])->save();
            }

            $this->audit->record(
                $status === 'active' ? 'central.tenant.activated' : 'central.tenant.suspended',
                $tenant,
                $oldValues,
                $tenant->only(['status', 'activated_at', 'suspended_at']),
                $tenant,
            );

            return $tenant;
        });
    }
}
