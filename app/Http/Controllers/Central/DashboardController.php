<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\CentralNotification;
use App\Models\Central\Invoice;
use App\Models\Central\JournalEntry;
use App\Models\Central\Module;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleProvisioningOperation;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $resourceIssueQuery = TenantModule::query()
            ->whereHas('module', fn ($query) => $query->where('is_available', true))
            ->where(function ($query): void {
                $query->whereDoesntHave('databaseConnection', fn ($query) => $query->whereNotNull('provisioned_at'))
                    ->orWhereDoesntHave('storage', fn ($query) => $query->where('status', 'ready')->whereNotNull('provisioned_at'));
            });

        $actionRequiredQuery = TenantModule::query()
            ->whereHas('module', fn ($query) => $query->where('is_available', true))
            ->where(function ($query): void {
                $query->whereDoesntHave('databaseConnection', fn ($query) => $query->whereNotNull('provisioned_at'))
                    ->orWhereDoesntHave('storage', fn ($query) => $query->where('status', 'ready')->whereNotNull('provisioned_at'))
                    ->orWhere('expires_at', '<=', now())
                    ->orWhereHas('provisioningOperations', fn ($query) => $query->where('status', 'failed'));
            });

        return view('central.dashboard', [
            'tenantCount' => Tenant::query()->count(),
            'activeTenantCount' => Tenant::query()->where('status', 'active')->count(),
            'pendingTenantCount' => Tenant::query()->where('status', 'pending')->count(),
            'tenantNeedsActivationCount' => Tenant::query()->where('status', '!=', 'active')->count(),
            'remoteModuleCount' => Module::query()->where('deployment_mode', 'remote')->count(),
            'remoteModuleIssueCount' => Module::query()
                ->where('deployment_mode', 'remote')
                ->whereIn('remote_health_status', ['degraded', 'down'])
                ->count(),
            'moduleResourceIssueCount' => (clone $resourceIssueQuery)->count(),
            'expiredModuleCount' => TenantModule::query()
                ->where('is_enabled', true)
                ->where('expires_at', '<=', now())
                ->count(),
            'remotePendingProvisionCount' => TenantModuleProvisioningOperation::query()
                ->where('status', 'pending_remote')
                ->count(),
            'failedProvisionCount' => TenantModuleProvisioningOperation::query()
                ->where('status', 'failed')
                ->count(),
            'actionRequiredCount' => (clone $actionRequiredQuery)->count(),
            'actionRequiredAssignments' => $actionRequiredQuery
                ->with(['tenant', 'module', 'databaseConnection', 'storage', 'provisioningOperations'])
                ->latest('updated_at')
                ->limit(8)
                ->get(),
            'remoteModules' => Module::query()
                ->where('deployment_mode', 'remote')
                ->orderByRaw("case remote_health_status when 'down' then 0 when 'degraded' then 1 when 'healthy' then 2 else 3 end")
                ->orderBy('name')
                ->limit(6)
                ->get(),
            'tenantAuditCount' => AuditLog::query()
                ->where('event', 'like', 'tenant.%')
                ->where('created_at', '>=', now()->subDay())
                ->count(),
            'monthlyPaymentAmount' => Payment::query()
                ->where('status', 'confirmed')
                ->where('received_at', '>=', now()->startOfMonth())
                ->sum('amount_cents'),
            'openInvoiceAmount' => Invoice::query()
                ->whereIn('status', ['issued', 'partial', 'overdue'])
                ->whereColumn('paid_cents', '<', 'total_cents')
                ->selectRaw('coalesce(sum(total_cents - paid_cents), 0) as balance')
                ->value('balance'),
            'partialInvoiceCount' => Invoice::query()->where('status', 'partial')->count(),
            'overdueInvoiceCount' => Invoice::query()->where('status', 'overdue')->count(),
            'postedJournalCount' => JournalEntry::query()->where('status', 'posted')->count(),
            'unreadNotificationCount' => CentralNotification::query()->where('status', 'unread')->count(),
            'criticalNotificationCount' => CentralNotification::query()
                ->where('status', 'unread')
                ->where('severity', 'critical')
                ->count(),
            'recentNotifications' => CentralNotification::query()
                ->with('tenant')
                ->where('status', 'unread')
                ->orderByRaw("case severity when 'critical' then 0 when 'warning' then 1 else 2 end")
                ->latest()
                ->limit(5)
                ->get(),
            'recentOpenInvoices' => Invoice::query()
                ->with('tenant')
                ->whereIn('status', ['issued', 'partial', 'overdue'])
                ->whereColumn('paid_cents', '<', 'total_cents')
                ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', ['overdue', 'partial'])
                ->orderBy('due_on')
                ->limit(6)
                ->get(),
            'recentTenants' => Tenant::query()
                ->withCount('moduleAssignments')
                ->with(['domains' => fn ($query) => $query->where('is_primary', true)])
                ->latest()
                ->limit(8)
                ->get(),
            'recentAuditLogs' => AuditLog::query()
                ->with(['tenant', 'actor'])
                ->latest('created_at')
                ->limit(8)
                ->get(),
        ]);
    }
}
