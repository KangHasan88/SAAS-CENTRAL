<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForgetLegacyCentralCookies
{
    /**
     * @var list<string>
     */
    private array $legacyCookieNames = [
        'kurmigo_usahaup_central_session',
        'kurmigo_usahaup_central_v2_session',
        'kurmigo_usahaup_central_v3_session',
        'kurmigo_usahaup_central_v4_session',
        'kurmigo_usahaup_central_v5_session',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->is('central') && ! $request->is('central/*')) {
            return $response;
        }

        foreach ($this->legacyCookieNames as $cookieName) {
            $response->headers->setCookie(cookie()->forget($cookieName, '/'));
            $response->headers->setCookie(cookie()->forget($cookieName, '/central'));
        }

        return $response;
    }
}
