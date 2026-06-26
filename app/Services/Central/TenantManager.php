<?php

namespace App\Services\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;

class TenantManager
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $attributes, array $moduleIds): Tenant
    {
        return DB::transaction(function () use ($attributes, $moduleIds): Tenant {
            $tenant = Tenant::query()->create([
                'name' => $attributes['name'],
                'slug' => $attributes['slug'],
                'status' => 'pending',
                'timezone' => $attributes['timezone'],
                'segment' => $attributes['segment'] ?? 'enterprise',
                'billing_profile' => $attributes['billing_profile'] ?? 'enterprise_standard',
                'customer_type' => $attributes['customer_type'] ?? 'company',
                'tax_treatment' => $attributes['tax_treatment'] ?? 'standard',
                'tax_identifier' => $attributes['tax_identifier'] ?? null,
                'billing_address' => $attributes['billing_address'] ?? null,
            ]);

            $tenant->domains()->create([
                'host' => strtolower(rtrim($attributes['host'], '.')),
                'is_primary' => true,
            ]);

            $availableModuleIds = Module::query()
                ->where('is_available', true)
                ->whereKey($moduleIds)
                ->pluck('id');

            foreach ($availableModuleIds as $moduleId) {
                $tenant->moduleAssignments()->create([
                    'module_id' => $moduleId,
                    'is_enabled' => false,
                ]);
            }

            $this->audit->record(
                'central.tenant.created',
                $tenant,
                newValues: $tenant->only(['name', 'slug', 'status', 'timezone', 'segment', 'billing_profile', 'customer_type', 'tax_treatment', 'tax_identifier']),
                tenant: $tenant,
            );

            return $tenant;
        });
    }

    public function update(Tenant $tenant, array $attributes): Tenant
    {
        return DB::transaction(function () use ($tenant, $attributes): Tenant {
            $lockedTenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->getKey());
            $primaryDomain = $lockedTenant->domains()->where('is_primary', true)->lockForUpdate()->first();
            $normalizedHost = strtolower(rtrim($attributes['host'], '.'));
            $oldValues = $lockedTenant->only(['name', 'slug', 'timezone', 'segment', 'billing_profile', 'customer_type', 'tax_treatment', 'tax_identifier', 'billing_address']);
            $oldValues['host'] = $primaryDomain?->host;

            $lockedTenant->update([
                'name' => $attributes['name'],
                'slug' => $attributes['slug'],
                'timezone' => $attributes['timezone'],
                'segment' => $attributes['segment'] ?? $lockedTenant->segment,
                'billing_profile' => $attributes['billing_profile'] ?? $lockedTenant->billing_profile,
                'customer_type' => $attributes['customer_type'] ?? $lockedTenant->customer_type,
                'tax_treatment' => $attributes['tax_treatment'] ?? $lockedTenant->tax_treatment,
                'tax_identifier' => $attributes['tax_identifier'] ?? null,
                'billing_address' => $attributes['billing_address'] ?? null,
            ]);

            if ($primaryDomain === null) {
                $primaryDomain = $lockedTenant->domains()->create([
                    'host' => $normalizedHost,
                    'is_primary' => true,
                ]);
            } elseif ($primaryDomain->host !== $normalizedHost) {
                $primaryDomain->update([
                    'host' => $normalizedHost,
                    'verified_at' => null,
                ]);
            }

            $newValues = $lockedTenant->only(['name', 'slug', 'timezone', 'segment', 'billing_profile', 'customer_type', 'tax_treatment', 'tax_identifier', 'billing_address']);
            $newValues['host'] = $primaryDomain->fresh()->host;

            $this->audit->record(
                'central.tenant.updated',
                $lockedTenant,
                oldValues: $oldValues,
                newValues: $newValues,
                tenant: $lockedTenant,
            );

            return $lockedTenant->fresh(['domains']);
        });
    }
}
