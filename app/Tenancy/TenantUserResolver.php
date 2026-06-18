<?php

namespace App\Tenancy;

use App\Models\Central\TenantUser;

class TenantUserResolver
{
    public function __construct(private readonly TenantContext $context) {}

    public function activeByEmail(string $email): ?TenantUser
    {
        $tenant = $this->context->tenant();

        return TenantUser::query()
            ->where('tenant_id', $tenant->getKey())
            ->where('email', strtolower($email))
            ->where('status', 'active')
            ->whereNull('suspended_at')
            ->first();
    }
}
