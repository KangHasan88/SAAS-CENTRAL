<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\FlushTenantResources;
use App\Http\Middleware\RequireCentralAdmin;
use App\Http\Middleware\RequireCentralPermission;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('central.login'));
        $middleware->append(FlushTenantResources::class);

        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'module' => EnsureModuleEnabled::class,
            'central.admin' => RequireCentralAdmin::class,
            'central.permission' => RequireCentralPermission::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
