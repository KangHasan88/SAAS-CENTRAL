<?php

namespace App\Services\Central;

use App\Models\Central\Tenant;
use App\Models\Central\TenantUser;
use InvalidArgumentException;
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
                'password' => $attributes['password'] ?? null,
                'status' => 'invited',
                'profile' => $attributes['profile'] ?? [],
                'invited_at' => now(),
                'password_set_at' => isset($attributes['password']) ? now() : null,
                'password_must_be_changed' => true,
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
        return $this->setStatus($tenantUser, 'active');
    }

    public function setPassword(TenantUser $tenantUser, string $password): TenantUser
    {
        return DB::transaction(function () use ($tenantUser, $password): TenantUser {
            $tenantUser = TenantUser::query()->lockForUpdate()->findOrFail($tenantUser->getKey());
            $oldValues = $tenantUser->only(['password_set_at', 'password_must_be_changed']);

            $tenantUser->forceFill([
                'password' => $password,
                'password_set_at' => now(),
                'password_must_be_changed' => true,
            ])->save();

            $this->audit->record(
                'central.tenant_user.password_reset',
                $tenantUser,
                $oldValues,
                $tenantUser->only(['password_set_at', 'password_must_be_changed']),
                $tenantUser->tenant,
            );

            return $tenantUser;
        });
    }

    public function setStatus(TenantUser $tenantUser, string $status): TenantUser
    {
        if (! in_array($status, ['active', 'suspended'], true)) {
            throw new InvalidArgumentException('Unsupported tenant user status.');
        }

        return DB::transaction(function () use ($tenantUser, $status): TenantUser {
            $tenantUser = TenantUser::query()->lockForUpdate()->findOrFail($tenantUser->getKey());
            $oldValues = $tenantUser->only(['status', 'activated_at', 'suspended_at']);

            if ($status === 'active') {
                $tenantUser->forceFill([
                    'status' => 'active',
                    'activated_at' => $tenantUser->activated_at ?? now(),
                    'suspended_at' => null,
                ])->save();
            }

            if ($status === 'suspended') {
                $tenantUser->forceFill([
                    'status' => 'suspended',
                    'suspended_at' => now(),
                ])->save();
            }

            $this->audit->record(
                $status === 'active' ? 'central.tenant_user.activated' : 'central.tenant_user.suspended',
                $tenantUser,
                $oldValues,
                $tenantUser->only(['status', 'activated_at', 'suspended_at']),
                $tenantUser->tenant,
            );

            return $tenantUser;
        });
    }
}
