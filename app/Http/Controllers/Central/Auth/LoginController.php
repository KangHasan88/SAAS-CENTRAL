<?php

namespace App\Http\Controllers\Central\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LoginController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()?->canAccessCentral()) {
            return redirect()->route('central.dashboard');
        }

        if ($request->user() !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('central.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        if (! Auth::attempt($credentials, false)) {
            return back()->withErrors([
                'email' => 'Kredensial tidak valid atau akses tidak tersedia.',
            ])->onlyInput('email');
        }

        if (! $request->user()?->canAccessCentral()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Kredensial tidak valid atau akses tidak tersedia.',
            ])->onlyInput('email');
        }

        $user = $request->user();

        if ($user->hasCentralMfa()) {
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->put([
                'central_mfa_user_id' => $user->getKey(),
                'central_mfa_started_at' => now()->getTimestamp(),
            ]);

            return redirect()->route('central.mfa.challenge');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('central.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('central.login');
    }

    public function resetSession(Request $request): Response
    {
        if ($request->hasSession()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $loginUrl = route('central.login');
        $cookieNames = array_values(array_unique(array_filter([
            (string) config('session.cookie'),
            'kurmigo_usahaup_central_session',
            'kurmigo_usahaup_central_v2_session',
            'kurmigo_usahaup_central_v3_session',
            'kurmigo_usahaup_central_v4_session',
            'kurmigo_usahaup_central_v5_session',
            'kurmigo_usahaup_central_v6_session',
            'XSRF-TOKEN',
        ])));
        $cookieJson = json_encode($cookieNames, JSON_THROW_ON_ERROR);
        $loginJson = json_encode($loginUrl, JSON_THROW_ON_ERROR);

        $html = <<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="1;url={$loginUrl}">
    <title>Reset Central Session</title>
</head>
<body>
    <p>Membersihkan session Central...</p>
    <script>
        const cookieNames = {$cookieJson};
        const paths = ['/', '/central'];
        cookieNames.forEach(function (name) {
            paths.forEach(function (path) {
                document.cookie = name + '=; Max-Age=0; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=' + path + '; SameSite=Lax';
            });
        });
        window.location.replace({$loginJson});
    </script>
    <p><a href="{$loginUrl}">Lanjut ke login Central</a></p>
</body>
</html>
HTML;

        return response($html)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->withCookie(cookie()->forget((string) config('session.cookie'), '/central'))
            ->withCookie(cookie()->forget((string) config('session.cookie'), '/'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_session', '/central'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_session', '/'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v2_session', '/central'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v2_session', '/'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v3_session', '/central'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v3_session', '/'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v4_session', '/central'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v4_session', '/'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v5_session', '/central'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v5_session', '/'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v6_session', '/central'))
            ->withCookie(cookie()->forget('kurmigo_usahaup_central_v6_session', '/'))
            ->withCookie(cookie()->forget('XSRF-TOKEN', '/central'))
            ->withCookie(cookie()->forget('XSRF-TOKEN', '/'));
    }
}
