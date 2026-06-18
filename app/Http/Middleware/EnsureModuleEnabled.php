<?php

namespace App\Http\Middleware;

use App\Models\Central\TenantModule;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        $assignment = TenantModule::query()
            ->where('tenant_id', $this->context->tenant()->getKey())
            ->whereHas('module', fn ($query) => $query
                ->where('key', $moduleKey)
                ->where('is_available', true))
            ->first();

        abort_unless($assignment?->grantsAccess(), 403, 'Module is not enabled.');

        return $next($request);
    }
}
