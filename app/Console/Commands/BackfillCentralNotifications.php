<?php

namespace App\Console\Commands;

use App\Models\Central\CentralNotification;
use App\Models\Central\Invoice;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleProvisioningOperation;
use App\Services\Central\CentralNotifier;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class BackfillCentralNotifications extends Command
{
    protected $signature = 'central:notifications-backfill {--dry-run : Preview notification candidates without writing data}';

    protected $description = 'Backfill Central notifications for existing operational items that need attention.';

    public function handle(CentralNotifier $notifier): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $prepared = 0;
        $skipped = 0;

        $this->backfillRemoteHealth($notifier, $dryRun, $prepared, $skipped);
        $this->backfillFailedProvisioning($notifier, $dryRun, $prepared, $skipped);
        $this->backfillOpenInvoices($notifier, $dryRun, $prepared, $skipped);

        $mode = $dryRun ? 'DRY RUN' : 'DONE';
        $this->info("{$mode}: {$prepared} notification(s) prepared, {$skipped} skipped.");

        return self::SUCCESS;
    }

    private function backfillRemoteHealth(CentralNotifier $notifier, bool $dryRun, int &$prepared, int &$skipped): void
    {
        Module::query()
            ->where('deployment_mode', 'remote')
            ->whereIn('remote_health_status', ['degraded', 'down'])
            ->orderBy('key')
            ->each(function (Module $module) use ($notifier, $dryRun, &$prepared, &$skipped): void {
                $status = (string) $module->remote_health_status;
                $severity = $status === 'down' ? 'critical' : 'warning';
                $title = "Remote module {$module->name} {$status}";
                $message = $module->remote_health_message
                    ?: "Health check remote module {$module->name} berada di status {$status}.";

                $this->createIfMissing(
                    notifier: $notifier,
                    category: 'remote_health',
                    severity: $severity,
                    title: $title,
                    message: $message,
                    tenant: null,
                    notifiable: $module,
                    actionLabel: 'Buka registry modul',
                    actionUrl: route('central.modules.index', ['q' => $module->key]),
                    payload: [
                        'module_key' => $module->key,
                        'health_status' => $status,
                        'health_checked_at' => $module->remote_health_checked_at?->toIso8601String(),
                    ],
                    dryRun: $dryRun,
                    prepared: $prepared,
                    skipped: $skipped,
                );
            });
    }

    private function backfillFailedProvisioning(CentralNotifier $notifier, bool $dryRun, int &$prepared, int &$skipped): void
    {
        TenantModuleProvisioningOperation::query()
            ->with(['tenantModule.tenant', 'tenantModule.module'])
            ->where('status', 'failed')
            ->orderByDesc('finished_at')
            ->orderByDesc('created_at')
            ->each(function (TenantModuleProvisioningOperation $operation) use ($notifier, $dryRun, &$prepared, &$skipped): void {
                $tenantModule = $operation->tenantModule;
                $tenant = $tenantModule?->tenant;
                $module = $tenantModule?->module;

                if (! $tenant || ! $module) {
                    return;
                }

                $this->createIfMissing(
                    notifier: $notifier,
                    category: 'provisioning',
                    severity: 'critical',
                    title: "Provisioning {$module->name} failed",
                    message: $operation->message ?: "Provisioning module {$module->name} untuk tenant {$tenant->name} gagal.",
                    tenant: $tenant,
                    notifiable: $operation,
                    actionLabel: 'Buka tenant',
                    actionUrl: route('central.tenants.show', $tenant),
                    payload: [
                        'tenant_slug' => $tenant->slug,
                        'module_key' => $module->key,
                        'operation_id' => $operation->getKey(),
                    ],
                    dryRun: $dryRun,
                    prepared: $prepared,
                    skipped: $skipped,
                );
            });
    }

    private function backfillOpenInvoices(CentralNotifier $notifier, bool $dryRun, int &$prepared, int &$skipped): void
    {
        Invoice::query()
            ->with('tenant')
            ->whereIn('status', ['issued', 'partial', 'overdue'])
            ->whereColumn('paid_cents', '<', 'total_cents')
            ->where(function ($query): void {
                $query
                    ->whereIn('status', ['partial', 'overdue'])
                    ->orWhere('due_on', '<', now()->toDateString());
            })
            ->orderBy('due_on')
            ->each(function (Invoice $invoice) use ($notifier, $dryRun, &$prepared, &$skipped): void {
                $tenant = $invoice->tenant;

                if (! $tenant) {
                    return;
                }

                $severity = $invoice->status === 'overdue' || ($invoice->due_on && $invoice->due_on->isPast())
                    ? 'critical'
                    : 'warning';

                $this->createIfMissing(
                    notifier: $notifier,
                    category: 'billing',
                    severity: $severity,
                    title: "Invoice {$invoice->number} membutuhkan follow-up",
                    message: "Invoice {$invoice->number} untuk {$tenant->name} masih memiliki outstanding ".money_idr($invoice->balanceCents()).'.',
                    tenant: $tenant,
                    notifiable: $invoice,
                    actionLabel: 'Buka invoice',
                    actionUrl: route('central.billing.invoices.show', $invoice),
                    payload: [
                        'invoice_number' => $invoice->number,
                        'status' => $invoice->status,
                        'due_on' => $invoice->due_on?->toDateString(),
                        'outstanding_cents' => $invoice->balanceCents(),
                    ],
                    dryRun: $dryRun,
                    prepared: $prepared,
                    skipped: $skipped,
                );
            });
    }

    private function createIfMissing(
        CentralNotifier $notifier,
        string $category,
        string $severity,
        string $title,
        string $message,
        ?Tenant $tenant,
        Model $notifiable,
        ?string $actionLabel,
        ?string $actionUrl,
        array $payload,
        bool $dryRun,
        int &$prepared,
        int &$skipped,
    ): void {
        if ($this->notificationExists($category, $notifiable)) {
            $skipped++;

            return;
        }

        $prepared++;

        if ($dryRun) {
            $this->line("Would create: {$title}");

            return;
        }

        $notifier->notify(
            category: $category,
            severity: $severity,
            title: $title,
            message: $message,
            tenant: $tenant,
            notifiable: $notifiable,
            actionLabel: $actionLabel,
            actionUrl: $actionUrl,
            payload: $payload,
        );
    }

    private function notificationExists(string $category, Model $notifiable): bool
    {
        return CentralNotification::query()
            ->where('category', $category)
            ->where('status', 'unread')
            ->where('notifiable_type', $notifiable->getMorphClass())
            ->where('notifiable_id', (string) $notifiable->getKey())
            ->exists();
    }
}
