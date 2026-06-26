<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\Central\AuditLogger;
use App\Services\Central\ProductionReadinessChecklist;
use App\Services\Security\TotpAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function show(Request $request, TotpAuthenticator $totp, ProductionReadinessChecklist $readiness): View
    {
        $user = $request->user();
        $secret = null;
        $uri = null;

        if (! $user->hasCentralMfa()) {
            $secret = $request->session()->get('central_mfa_setup_secret') ?: $totp->generateSecret();
            $request->session()->put('central_mfa_setup_secret', $secret);
            $uri = $totp->provisioningUri($secret, $user->email);
        }

        return view('central.security.mfa', [
            'user' => $user,
            'secret' => $secret,
            'provisioningUri' => $uri,
            'recoveryCodes' => $request->session()->pull('central_mfa_recovery_codes'),
            'readinessChecks' => $readiness->checks()->groupBy('group'),
            'readinessSummary' => $readiness->summary(),
        ]);
    }

    public function confirm(
        Request $request,
        TotpAuthenticator $totp,
        AuditLogger $audit,
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $secret = (string) $request->session()->get('central_mfa_setup_secret');

        if ($secret === '') {
            return back()->withErrors(['code' => 'Sesi setup MFA berakhir. Muat ulang halaman.']);
        }

        $counter = $totp->verify($secret, $validated['code']);

        if ($counter === null) {
            return back()->withErrors(['code' => 'Kode authenticator tidak valid.']);
        }

        $recoveryCodes = $totp->recoveryCodes();
        $user = $request->user();
        $user->forceFill([
            'central_mfa_secret' => $secret,
            'central_mfa_recovery_codes' => array_map($totp->recoveryHash(...), $recoveryCodes),
            'central_mfa_confirmed_at' => now(),
            'central_mfa_last_counter' => $counter,
        ])->save();

        $request->session()->forget('central_mfa_setup_secret');
        $request->session()->put('central_mfa_recovery_codes', $recoveryCodes);
        $audit->record('central.auth.mfa_enabled', $user);

        return redirect()->route('central.security.mfa')->with('status', 'MFA Central berhasil diaktifkan.');
    }

    public function disable(
        Request $request,
        TotpAuthenticator $totp,
        AuditLogger $audit,
    ): RedirectResponse {
        $validated = $request->validate([
            'password' => ['required', 'string', 'max:1024'],
            'code' => ['required', 'digits:6'],
        ]);
        $user = $request->user();

        if (! $user->hasCentralMfa()) {
            return redirect()->route('central.security.mfa')->withErrors([
                'code' => 'MFA Central belum aktif untuk akun ini.',
            ]);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password saat ini tidak valid.']);
        }

        $counter = $totp->verify($user->central_mfa_secret, $validated['code'], $user->central_mfa_last_counter);

        if ($counter === null) {
            return back()->withErrors(['code' => 'Kode authenticator tidak valid atau sudah digunakan.']);
        }

        $user->forceFill([
            'central_mfa_secret' => null,
            'central_mfa_recovery_codes' => null,
            'central_mfa_confirmed_at' => null,
            'central_mfa_last_counter' => null,
        ])->save();
        $audit->record('central.auth.mfa_disabled', $user);

        return redirect()->route('central.security.mfa')->with('status', 'MFA Central dinonaktifkan.');
    }
}
