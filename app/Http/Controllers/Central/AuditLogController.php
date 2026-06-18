<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'event' => ['nullable', 'string', 'max:100'],
            'tenant_id' => ['nullable', 'uuid', 'exists:tenants,id'],
        ]);

        $logs = AuditLog::query()
            ->with(['actor', 'tenant'])
            ->when($validated['event'] ?? null, fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($validated['tenant_id'] ?? null, fn (Builder $query, string $tenantId) => $query->where('tenant_id', $tenantId))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('central.audit-logs.index', [
            'logs' => $logs,
            'events' => AuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event'),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => $validated,
        ]);
    }
}
