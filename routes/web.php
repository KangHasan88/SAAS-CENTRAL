<?php

use App\Http\Controllers\Central\AuditLogController;
use App\Http\Controllers\Central\Auth\LoginController;
use App\Http\Controllers\Central\DashboardController;
use App\Http\Controllers\Central\ModuleController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\TenantLifecycleController;
use App\Http\Controllers\Central\TenantModuleController;
use App\Http\Controllers\Central\TenantModuleProvisioningController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/central');

Route::middleware('guest')->group(function (): void {
    Route::get('/central/login', [LoginController::class, 'create'])->name('central.login');
    Route::post('/central/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('central.login.store');
});

Route::post('/central/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('central.logout');

Route::prefix('central')->middleware(['auth', 'central.admin'])->name('central.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('audit-logs', AuditLogController::class)
        ->middleware('central.permission:central.audit.view')
        ->name('audit-logs.index');
    Route::resource('modules', ModuleController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('central.permission:central.modules.manage');
    Route::resource('tenants', TenantController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
        ->middleware('central.permission:central.tenants.manage');
    Route::put('tenants/{tenant}/domains/{domain}/verify', [TenantLifecycleController::class, 'verifyDomain'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.domains.verify');
    Route::put('tenants/{tenant}/status', [TenantLifecycleController::class, 'updateStatus'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.status.update');
    Route::put('tenants/{tenant}/modules/{module}/settings', [TenantModuleController::class, 'settings'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.settings');
    Route::put('tenants/{tenant}/modules/{module}', [TenantModuleController::class, 'update'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.update');
    Route::post('tenants/{tenant}/modules/{module}/provision', [TenantModuleProvisioningController::class, 'store'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.provision');
});
