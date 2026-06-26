<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\FlushTenantResources;
use App\Http\Middleware\ForgetLegacyCentralCookies;
use App\Http\Middleware\RequireCentralAdmin;
use App\Http\Middleware\RequireCentralPermission;
use App\Http\Middleware\EnsureTenantModuleAccess;
use App\Http\Middleware\RequireTenantUser;
use App\Http\Middleware\RequireTenantRole;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

require_once __DIR__.'/../app/Support/helpers.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map(
            static fn (string $proxy): string => trim($proxy),
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        )));

        if ($trustedProxies !== []) {
            $middleware->trustProxies($trustedProxies, Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO);
        }

        $middleware->redirectGuestsTo(fn (Request $request): string => route('central.login'));
        $middleware->append(FlushTenantResources::class);
        $middleware->append(ForgetLegacyCentralCookies::class);
        $middleware->validateCsrfTokens(except: [
            'module-launch/verify',
            'module-provisioning/callback',
            'module-health/callback',
        ]);

        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'tenant.auth' => RequireTenantUser::class,
            'tenant.role' => RequireTenantRole::class,
            'tenant.module' => EnsureTenantModuleAccess::class,
            'module' => EnsureModuleEnabled::class,
            'central.admin' => RequireCentralAdmin::class,
            'central.permission' => RequireCentralPermission::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
