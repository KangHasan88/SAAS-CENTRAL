<?php

namespace App\Http\Middleware;

use App\Models\Central\TenantUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTenantRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $tenantUser = $request->attributes->get('tenant_user');

        abort_unless($tenantUser instanceof TenantUser, 403);
        abort_unless($tenantUser->hasRole(...$roles), 403);

        return $next($request);
    }
}
