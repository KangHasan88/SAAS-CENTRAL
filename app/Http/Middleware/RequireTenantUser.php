<?php

namespace App\Http\Middleware;

use App\Models\Central\TenantUser;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTenantUser
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->context->tenant();
        $tenantUserId = $request->session()->get('tenant_user_id');

        $tenantUser = is_string($tenantUserId)
            ? TenantUser::query()
                ->whereKey($tenantUserId)
                ->where('tenant_id', $tenant->getKey())
                ->where('status', 'active')
                ->whereNull('suspended_at')
                ->first()
            : null;

        if ($tenantUser === null) {
            $request->session()->forget('tenant_user_id');

            return redirect()->route('tenant.login');
        }

        $request->attributes->set('tenant_user', $tenantUser);

        if (
            $tenantUser->password_must_be_changed
            && ! $request->routeIs('tenant.password.*')
            && ! $request->routeIs('tenant.logout')
        ) {
            return redirect()->route('tenant.password.edit');
        }

        return $next($request);
    }
}
