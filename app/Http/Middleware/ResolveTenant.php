<?php

namespace App\Http\Middleware;

use App\Models\Central\TenantDomain;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(rtrim($request->getHost(), '.'));

        $domain = TenantDomain::query()
            ->with('tenant')
            ->where('host', $host)
            ->whereNotNull('verified_at')
            ->first();

        abort_unless($domain?->tenant?->isActive(), 404);

        $this->context->set($domain->tenant);

        try {
            return $next($request);
        } finally {
            $this->context->forget();
        }
    }
}
