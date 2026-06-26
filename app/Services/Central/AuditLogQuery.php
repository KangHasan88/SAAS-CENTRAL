<?php

namespace App\Services\Central;

use App\Models\Central\AuditLog;
use Illuminate\Database\Eloquent\Builder;

class AuditLogQuery
{
    public function build(array $filters): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');

        return AuditLog::query()
            ->with(['actor', 'tenant'])
            ->when($search !== '', function (Builder $query) use ($escapedSearch): void {
                $query->where(function (Builder $query) use ($escapedSearch): void {
                    $query->where('event', 'like', "%{$escapedSearch}%")
                        ->orWhere('request_id', 'like', "%{$escapedSearch}%")
                        ->orWhere('ip_address', 'like', "%{$escapedSearch}%")
                        ->orWhere('new_values->email', 'like', "%{$escapedSearch}%")
                        ->orWhere('new_values->tenant_user_email', 'like', "%{$escapedSearch}%")
                        ->orWhere('new_values->module_key', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('actor', fn (Builder $actorQuery) => $actorQuery->where('email', 'like', "%{$escapedSearch}%"))
                        ->orWhereHas('tenant', fn (Builder $tenantQuery) => $tenantQuery->where('name', 'like', "%{$escapedSearch}%")->orWhere('slug', 'like', "%{$escapedSearch}%"));
                });
            })
            ->when(($filters['scope'] ?? null) === 'central', fn (Builder $query) => $query->where('event', 'like', 'central.%'))
            ->when(($filters['scope'] ?? null) === 'tenant', fn (Builder $query) => $query->where('event', 'like', 'tenant.%'))
            ->when($filters['event'] ?? null, fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($filters['tenant_id'] ?? null, fn (Builder $query, string $tenantId) => $query->where('tenant_id', $tenantId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', $date.' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', $date.' 23:59:59'));
    }
}
