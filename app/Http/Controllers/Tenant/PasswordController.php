<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\TenantUser;
use App\Services\Central\AuditLogger;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request, TenantContext $context): View
    {
        return view('tenant.password.edit', [
            'tenant' => $context->tenant(),
            'tenantUser' => $request->attributes->get('tenant_user'),
        ]);
    }

    public function update(Request $request, TenantContext $context, AuditLogger $audit): RedirectResponse
    {
        $tenantUser = $request->attributes->get('tenant_user');
        abort_unless($tenantUser instanceof TenantUser, 403);

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($tenantUser->password === null || ! Hash::check($validated['current_password'], $tenantUser->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini tidak valid.',
            ]);
        }

        $oldValues = $tenantUser->only(['password_set_at', 'password_must_be_changed']);
        $tenantUser->forceFill([
            'password' => $validated['password'],
            'password_set_at' => now(),
            'password_must_be_changed' => false,
        ])->save();

        $audit->record(
            'tenant.auth.password_changed',
            $tenantUser,
            $oldValues,
            [
                ...$tenantUser->only(['password_set_at', 'password_must_be_changed']),
                'tenant_user_id' => $tenantUser->getKey(),
                'email' => $tenantUser->email,
            ],
            $context->tenant(),
        );

        return redirect()->route('tenant.dashboard')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
