<?php

namespace App\Services\Central;

use App\Models\Central\Tenant;
use App\Models\Central\TenantUser;
use Illuminate\Support\Facades\DB;

class TenantUserManager
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function invite(Tenant $tenant, array $attributes): TenantUser
    {
        return DB::transaction(function () use ($tenant, $attributes): TenantUser {
            $tenantUser = TenantUser::query()->create([
                'tenant_id' => $tenant->getKey(),
                'name' => $attributes['name'],
                'email' => strtolower($attributes['email']),
                'status' => 'invited',
                'profile' => $attributes['profile'] ?? [],
                'invited_at' => now(),
            ]);

            $this->audit->record(
                'central.tenant_user.invited',
                $tenantUser,
                newValues: $tenantUser->only(['name', 'email', 'status']),
                tenant: $tenant,
            );

            return $tenantUser;
        });
    }

    public function activate(TenantUser $tenantUser): TenantUser
    {
        return DB::transaction(function () use ($tenantUser): TenantUser {
            $tenantUser = TenantUser::query()->lockForUpdate()->findOrFail($tenantUser->getKey());
            $oldValues = $tenantUser->only(['status', 'activated_at', 'suspended_at']);

            $tenantUser->forceFill([
                'status' => 'active',
                'activated_at' => $tenantUser->activated_at ?? now(),
                'suspended_at' => null,
            ])->save();

            $this->audit->record(
                'central.tenant_user.activated',
                $tenantUser,
                $oldValues,
                $tenantUser->only(['status', 'activated_at', 'suspended_at']),
                $tenantUser->tenant,
            );

            return $tenantUser;
        });
    }
}
