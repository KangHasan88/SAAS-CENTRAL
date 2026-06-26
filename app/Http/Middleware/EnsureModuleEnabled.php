<?php

namespace App\Http\Middleware;

use App\Services\Tenant\TenantModuleEntitlement;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly TenantModuleEntitlement $entitlement,
    ) {}

    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        $decision = $this->entitlement->decision($this->context->tenant(), $moduleKey);
        if (! $decision->allowed) {
            return response()->view('tenant.errors.module-access', [
                'tenant' => $this->context->tenant(),
                'module' => $decision->assignment?->module,
                'decision' => $decision,
            ], $decision->status);
        }

        return $next($request);
    }
}
