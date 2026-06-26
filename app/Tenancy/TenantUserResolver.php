<?php

namespace App\Tenancy;

use App\Models\Central\TenantUser;
use Illuminate\Support\Facades\Hash;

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

    public function activeByCredentials(string $email, string $password): ?TenantUser
    {
        $tenantUser = $this->activeByEmail($email);

        if ($tenantUser === null || $tenantUser->password === null) {
            return null;
        }

        return Hash::check($password, $tenantUser->password) ? $tenantUser : null;
    }
}
