<?php

use App\Http\Controllers\Central\AuditLogController;
use App\Http\Controllers\Central\AccountingController;
use App\Http\Controllers\Central\Auth\LoginController;
use App\Http\Controllers\Central\BillingController;
use App\Http\Controllers\Central\Auth\MfaChallengeController;
use App\Http\Controllers\Central\DashboardController;
use App\Http\Controllers\Central\FinanceController;
use App\Http\Controllers\Central\MfaController;
use App\Http\Controllers\Central\ModuleController;
use App\Http\Controllers\Central\NotificationController;
use App\Http\Controllers\Central\RemoteModuleHealthCallbackController;
use App\Http\Controllers\Central\RemoteModuleProvisioningCallbackController;
use App\Http\Controllers\Central\ReportingController;
use App\Http\Controllers\Central\SearchController;
use App\Http\Controllers\Central\SettingController;
use App\Http\Controllers\Central\TaxCenterController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\TenantLifecycleController;
use App\Http\Controllers\Central\TenantModuleController as CentralTenantModuleController;
use App\Http\Controllers\Central\TenantModuleProvisioningController;
use App\Http\Controllers\Central\TenantUserController;
use App\Http\Controllers\Tenant\Auth\LoginController as TenantLoginController;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboardController;
use App\Http\Controllers\Tenant\ModuleLaunchController as TenantModuleLaunchController;
use App\Http\Controllers\Tenant\ModuleController as TenantModuleController;
use App\Http\Controllers\Tenant\PasswordController as TenantPasswordController;
use App\Http\Controllers\Tenant\RemoteModuleLaunchVerificationController;
use App\Http\Controllers\Tenant\TransactionController as TenantTransactionController;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::redirect('/', '/central');

Route::get('/central/reset-session', [LoginController::class, 'resetSession'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->name('central.session.reset');
Route::get('/central/login', [LoginController::class, 'create'])->name('central.login');
Route::redirect('/central', '/central/login');

Route::middleware('guest')->group(function (): void {
    Route::post('/central/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('central.login.store');
    Route::get('/central/mfa-challenge', [MfaChallengeController::class, 'create'])
        ->name('central.mfa.challenge');
    Route::post('/central/mfa-challenge', [MfaChallengeController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('central.mfa.challenge.store');
});

Route::post('/central/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('central.logout');

Route::post('/module-launch/verify', RemoteModuleLaunchVerificationController::class)
    ->middleware('throttle:60,1')
    ->name('module-launch.verify');

Route::post('/module-provisioning/callback', RemoteModuleProvisioningCallbackController::class)
    ->middleware('throttle:60,1')
    ->name('module-provisioning.callback');

Route::post('/module-health/callback', RemoteModuleHealthCallbackController::class)
    ->middleware('throttle:120,1')
    ->name('module-health.callback');

Route::middleware('tenant')->name('tenant.')->group(function (): void {
    Route::get('/tenant/login', [TenantLoginController::class, 'create'])->name('login');
    Route::post('/tenant/login', [TenantLoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::post('/tenant/logout', [TenantLoginController::class, 'destroy'])
        ->middleware('tenant.auth')
        ->name('logout');
    Route::get('/tenant/password', [TenantPasswordController::class, 'edit'])
        ->middleware('tenant.auth')
        ->name('password.edit');
    Route::put('/tenant/password', [TenantPasswordController::class, 'update'])
        ->middleware('tenant.auth')
        ->name('password.update');
    Route::get('/tenant', TenantDashboardController::class)
        ->middleware('tenant.auth')
        ->name('dashboard');
    Route::get('/tenant/modules/{module:key}/launch', TenantModuleLaunchController::class)
        ->middleware(['tenant.auth', 'tenant.module'])
        ->name('modules.launch');
    Route::get('/tenant/modules/{module:key}', [TenantModuleController::class, 'show'])
        ->middleware(['tenant.auth', 'tenant.module'])
        ->name('modules.show');
    Route::get('/tenant/modules/{module:key}/transactions/{section}', [TenantTransactionController::class, 'index'])
        ->middleware(['tenant.auth', 'tenant.module'])
        ->name('modules.transactions.index');
    Route::get('/tenant/modules/{module:key}/transactions/{section}/actions/{action}', [TenantTransactionController::class, 'action'])
        ->middleware(['tenant.auth', 'tenant.module'])
        ->name('modules.transactions.actions.show');
    Route::post('/tenant/modules/{module:key}/transactions/{section}/actions/{action}', [TenantTransactionController::class, 'store'])
        ->middleware(['tenant.auth', 'tenant.module', 'throttle:30,1'])
        ->name('modules.transactions.actions.store');
    Route::get('/tenant/modules/{module:key}/transactions/{section}/records/{transaction}', [TenantTransactionController::class, 'show'])
        ->middleware(['tenant.auth', 'tenant.module'])
        ->name('modules.transactions.show');
    Route::put('/tenant/modules/{module:key}/transactions/{section}/records/{transaction}', [TenantTransactionController::class, 'update'])
        ->middleware(['tenant.auth', 'tenant.module', 'throttle:30,1'])
        ->name('modules.transactions.update');
    Route::post('/tenant/modules/{module:key}/transactions/{section}/records/{transaction}/attachments', [TenantTransactionController::class, 'uploadAttachment'])
        ->middleware(['tenant.auth', 'tenant.module', 'throttle:20,1'])
        ->name('modules.transactions.attachments.store');
    Route::get('/tenant/modules/{module:key}/transactions/{section}/records/{transaction}/attachments/{attachment}', [TenantTransactionController::class, 'downloadAttachment'])
        ->middleware(['tenant.auth', 'tenant.module', 'throttle:60,1'])
        ->name('modules.transactions.attachments.download');
    Route::post('/tenant/modules/{module:key}/transactions/{section}/records/{transaction}/{transition}', [TenantTransactionController::class, 'transition'])
        ->whereIn('transition', ['submit', 'approve', 'reject'])
        ->middleware(['tenant.auth', 'tenant.module', 'throttle:30,1'])
        ->name('modules.transactions.transition');
});

Route::prefix('central')->middleware(['auth', 'central.admin'])->name('central.')->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('search', SearchController::class)
        ->name('search.index');
    Route::get('billing', BillingController::class)
        ->middleware('central.permission:central.billing.view')
        ->name('billing.index');
    Route::post('billing/subscriptions/{subscription}/invoices', [BillingController::class, 'storeInvoice'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.subscriptions.invoices.store');
    Route::post('billing/subscriptions/sync', [BillingController::class, 'syncSubscriptions'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.subscriptions.sync');
    Route::get('billing/invoices/{invoice}', [BillingController::class, 'showInvoice'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.invoices.show');
    Route::get('billing/invoices-export', [BillingController::class, 'exportInvoices'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.invoices.export');
    Route::put('billing/invoices/{invoice}/issue', [BillingController::class, 'issueInvoice'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.invoices.issue');
    Route::put('billing/invoices/{invoice}/void', [BillingController::class, 'voidInvoice'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.invoices.void');
    Route::get('billing/invoices/{invoice}/pdf', [BillingController::class, 'downloadInvoicePdf'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.invoices.pdf');
    Route::post('billing/invoices/{invoice}/payments', [BillingController::class, 'storeInvoicePayment'])
        ->middleware('central.permission:central.billing.view')
        ->name('billing.invoices.payments.store');
    Route::get('finance', FinanceController::class)
        ->middleware('central.permission:central.finance.view')
        ->name('finance.index');
    Route::get('finance/payments-export', [FinanceController::class, 'exportPayments'])
        ->middleware('central.permission:central.finance.view')
        ->name('finance.payments.export');
    Route::get('finance/receivables-export', [FinanceController::class, 'exportReceivables'])
        ->middleware('central.permission:central.finance.view')
        ->name('finance.receivables.export');
    Route::get('accounting', AccountingController::class)
        ->middleware('central.permission:central.accounting.view')
        ->name('accounting.index');
    Route::get('accounting/accounts-export', [AccountingController::class, 'exportAccounts'])
        ->middleware('central.permission:central.accounting.view')
        ->name('accounting.accounts.export');
    Route::get('accounting/journals-export', [AccountingController::class, 'exportJournals'])
        ->middleware('central.permission:central.accounting.view')
        ->name('accounting.journals.export');
    Route::get('reporting', ReportingController::class)
        ->middleware('central.permission:central.reporting.view')
        ->name('reporting.index');
    Route::get('reporting/export', [ReportingController::class, 'export'])
        ->middleware('central.permission:central.reporting.view')
        ->name('reporting.export');
    Route::get('tax-center', TaxCenterController::class)
        ->middleware('central.permission:central.reporting.view')
        ->name('tax-center.index');
    Route::get('tax-center/export', [TaxCenterController::class, 'export'])
        ->middleware('central.permission:central.reporting.view')
        ->name('tax-center.export');
    Route::get('security/mfa', [MfaController::class, 'show'])->name('security.mfa');
    Route::post('security/mfa', [MfaController::class, 'confirm'])
        ->middleware('throttle:5,1')
        ->name('security.mfa.confirm');
    Route::delete('security/mfa', [MfaController::class, 'disable'])
        ->middleware('throttle:5,1')
        ->name('security.mfa.disable');
    Route::get('settings', SettingController::class)
        ->middleware('central.permission:central.settings.manage')
        ->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])
        ->middleware('central.permission:central.settings.manage')
        ->name('settings.update');
    Route::get('audit-logs', AuditLogController::class)
        ->middleware('central.permission:central.audit.view')
        ->name('audit-logs.index');
    Route::get('audit-logs/export', [AuditLogController::class, 'export'])
        ->middleware('central.permission:central.audit.view')
        ->name('audit-logs.export');
    Route::get('notifications', NotificationController::class)
        ->middleware('central.permission:central.notifications.view')
        ->name('notifications.index');
    Route::get('notifications/export', [NotificationController::class, 'export'])
        ->middleware('central.permission:central.notifications.view')
        ->name('notifications.export');
    Route::post('notifications/backfill', [NotificationController::class, 'backfill'])
        ->middleware(['central.permission:central.notifications.view', 'throttle:10,1'])
        ->name('notifications.backfill');
    Route::put('notifications/read-filtered', [NotificationController::class, 'markFilteredAsRead'])
        ->middleware(['central.permission:central.notifications.view', 'throttle:10,1'])
        ->name('notifications.read-filtered');
    Route::put('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->middleware('central.permission:central.notifications.view')
        ->name('notifications.read');
    Route::resource('modules', ModuleController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('central.permission:central.modules.manage');
    Route::resource('tenants', TenantController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
        ->middleware('central.permission:central.tenants.manage');
    Route::get('tenants/{tenant}/users', [TenantUserController::class, 'index'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.users.index');
    Route::get('tenants/{tenant}/users/create', [TenantUserController::class, 'create'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.users.create');
    Route::post('tenants/{tenant}/users', [TenantUserController::class, 'store'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.users.store');
    Route::get('tenants/{tenant}/users/{tenantUser}/password', [TenantUserController::class, 'editPassword'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.users.password.edit');
    Route::put('tenants/{tenant}/users/{tenantUser}/password', [TenantUserController::class, 'updatePassword'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.users.password.update');
    Route::put('tenants/{tenant}/users/{tenantUser}/status', [TenantUserController::class, 'updateStatus'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.users.status.update');
    Route::put('tenants/{tenant}/domains/{domain}/verify', [TenantLifecycleController::class, 'verifyDomain'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.domains.verify');
    Route::put('tenants/{tenant}/status', [TenantLifecycleController::class, 'updateStatus'])
        ->middleware('central.permission:central.tenants.manage')
        ->name('tenants.status.update');
    Route::put('tenants/{tenant}/modules/{module}/settings', [CentralTenantModuleController::class, 'settings'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.settings');
    Route::put('tenants/{tenant}/modules/{module}', [CentralTenantModuleController::class, 'update'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.update');
    Route::post('tenants/{tenant}/modules/{module}/provision', [TenantModuleProvisioningController::class, 'store'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.provision');
    Route::post('tenants/{tenant}/modules/{module}/provision/{operation}/retry', [TenantModuleProvisioningController::class, 'retry'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.provision.retry');
    Route::post('tenants/{tenant}/modules/{module}/provision/{operation}/fail', [TenantModuleProvisioningController::class, 'fail'])
        ->middleware('central.permission:central.modules.manage')
        ->name('tenants.modules.provision.fail');
});
