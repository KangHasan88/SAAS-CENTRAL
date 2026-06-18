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
    Route::get('audit-logs', AuditLogController::class)->name('audit-logs.index');
    Route::resource('modules', ModuleController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('tenants', TenantController::class)->only(['index', 'create', 'store', 'show']);
    Route::put('tenants/{tenant}/domains/{domain}/verify', [TenantLifecycleController::class, 'verifyDomain'])
        ->name('tenants.domains.verify');
    Route::put('tenants/{tenant}/status', [TenantLifecycleController::class, 'updateStatus'])
        ->name('tenants.status.update');
    Route::put('tenants/{tenant}/modules/{module}/settings', [TenantModuleController::class, 'settings'])
        ->name('tenants.modules.settings');
    Route::put('tenants/{tenant}/modules/{module}', [TenantModuleController::class, 'update'])
        ->name('tenants.modules.update');
    Route::post('tenants/{tenant}/modules/{module}/provision', [TenantModuleProvisioningController::class, 'store'])
        ->name('tenants.modules.provision');
});
