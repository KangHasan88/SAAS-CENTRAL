<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCentralPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless($user?->canAccessCentral(), 403);

        foreach ($permissions as $permission) {
            if ($user->hasCentralPermission($permission)) {
                return $next($request);
            }
        }

        abort(403);
    }
}
