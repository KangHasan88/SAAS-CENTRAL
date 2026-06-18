<?php

namespace App\Tenancy;

use App\Models\Central\Tenant;
use LogicException;

class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        if ($this->tenant !== null && ! $this->tenant->is($tenant)) {
            throw new LogicException('Tenant context cannot change during a request.');
        }

        $this->tenant = $tenant;
    }

    public function tenant(): Tenant
    {
        return $this->tenant ?? throw new LogicException('Tenant has not been resolved.');
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function forget(): void
    {
        $this->tenant = null;
    }
}
