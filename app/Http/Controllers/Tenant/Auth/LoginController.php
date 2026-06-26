<?php

namespace App\Http\Controllers\Tenant\Auth;

use App\Http\Controllers\Controller;
use App\Models\Central\TenantUser;
use App\Services\Central\AuditLogger;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantUserResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(TenantContext $context): View
    {
        return view('tenant.auth.login', ['tenant' => $context->tenant()]);
    }

    public function store(
        Request $request,
        TenantContext $context,
        TenantUserResolver $resolver,
        AuditLogger $audit,
    ): RedirectResponse {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $tenantUser = $resolver->activeByCredentials($credentials['email'], $credentials['password']);

        if ($tenantUser === null) {
            return back()->withErrors([
                'email' => 'Kredensial tenant tidak valid atau akses belum aktif.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('tenant_user_id', $tenantUser->getKey());

        $audit->record(
            'tenant.auth.login',
            $tenantUser,
            newValues: ['tenant_user_id' => $tenantUser->getKey(), 'email' => $tenantUser->email],
            tenant: $context->tenant(),
        );

        if ($tenantUser->password_must_be_changed) {
            return redirect()->route('tenant.password.edit');
        }

        return redirect()->intended(route('tenant.dashboard'));
    }

    public function destroy(Request $request, TenantContext $context, AuditLogger $audit): RedirectResponse
    {
        $tenantUser = $request->attributes->get('tenant_user');

        if ($tenantUser instanceof TenantUser) {
            $audit->record(
                'tenant.auth.logout',
                $tenantUser,
                newValues: ['tenant_user_id' => $tenantUser->getKey(), 'email' => $tenantUser->email],
                tenant: $context->tenant(),
            );
        }

        $request->session()->forget('tenant_user_id');
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login');
    }
}
