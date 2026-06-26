<?php

namespace App\Http\Controllers\Central\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Central\AuditLogger;
use App\Services\Security\TotpAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MfaChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('central.login');
        }

        return view('central.auth.mfa-challenge');
    }

    public function store(
        Request $request,
        TotpAuthenticator $totp,
        AuditLogger $audit,
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('central.login')->withErrors([
                'code' => 'Sesi MFA berakhir. Silakan login kembali.',
            ]);
        }

        $code = strtoupper(trim($validated['code']));
        $counter = ctype_digit($code)
            ? $totp->verify($user->central_mfa_secret, $code, $user->central_mfa_last_counter)
            : null;
        $recoveryHashes = $user->central_mfa_recovery_codes ?? [];
        $recoveryHash = $totp->recoveryHash($code);
        $recoveryIndex = array_search($recoveryHash, $recoveryHashes, true);

        if ($counter === null && $recoveryIndex === false) {
            return back()->withErrors([
                'code' => 'Kode autentikasi tidak valid atau sudah digunakan.',
            ]);
        }

        if ($counter !== null) {
            $user->forceFill(['central_mfa_last_counter' => $counter])->save();
        } else {
            unset($recoveryHashes[$recoveryIndex]);
            $user->forceFill(['central_mfa_recovery_codes' => array_values($recoveryHashes)])->save();
        }

        Auth::login($user, false);
        $request->session()->forget(['central_mfa_user_id', 'central_mfa_started_at']);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        $audit->record('central.auth.mfa_verified', $user, newValues: [
            'method' => $counter !== null ? 'totp' : 'recovery_code',
        ]);

        return redirect()->intended(route('central.dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('central_mfa_user_id');
        $startedAt = (int) $request->session()->get('central_mfa_started_at', 0);

        if (! $userId || $startedAt < now()->subMinutes(5)->getTimestamp()) {
            $request->session()->forget(['central_mfa_user_id', 'central_mfa_started_at']);

            return null;
        }

        return User::query()
            ->whereKey($userId)
            ->where('is_central_admin', true)
            ->where('status', 'active')
            ->whereNotNull('central_mfa_confirmed_at')
            ->first();
    }
}
