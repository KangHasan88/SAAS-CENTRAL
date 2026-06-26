<?php

namespace App\Http\Middleware;

use App\Models\Central\Module;
use App\Services\Tenant\TenantModuleEntitlement;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantModuleAccess
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly TenantModuleEntitlement $entitlement,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $module = $request->route('module');
        abort_unless($module instanceof Module, 404);

        $decision = $this->entitlement->decision($this->context->tenant(), $module);
        if (! $decision->allowed) {
            return response()->view('tenant.errors.module-access', [
                'tenant' => $this->context->tenant(),
                'module' => $decision->assignment?->module ?? $module,
                'decision' => $decision,
            ], $decision->status);
        }

        $assignment = $decision->assignment;

        $request->attributes->set('tenant_module_assignment', $assignment);

        return $next($request);
    }
}
