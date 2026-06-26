<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleProvisioningOperation;
use App\Services\Central\CentralNotifier;
use App\Services\Central\TenantModuleProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantModuleProvisioningController extends Controller
{
    public function store(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleProvisioner $provisioner,
    ): RedirectResponse {
        $provisioner->provision($tenant, $module, $request->user()?->getAuthIdentifier());

        return back()->with([
            'status' => $module->isRemote()
                ? 'Remote provisioning request berhasil disiapkan.'
                : 'Database dan storage modul berhasil diprovisioning.',
            'status_module_id' => $module->getKey(),
        ]);
    }

    public function retry(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleProvisioningOperation $operation,
        TenantModuleProvisioner $provisioner,
    ): RedirectResponse {
        $this->authorizeOperation($tenant, $module, $operation);

        $provisioner->retryRemote($operation, $request->user()?->getAuthIdentifier());

        return back()->with([
            'status' => 'Retry remote provisioning berhasil disiapkan.',
            'status_module_id' => $module->getKey(),
        ]);
    }

    public function fail(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleProvisioningOperation $operation,
        TenantModuleProvisioner $provisioner,
        CentralNotifier $notifier,
    ): RedirectResponse {
        $this->authorizeOperation($tenant, $module, $operation);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:255'],
        ]);

        $provisioner->markRemoteFailed($operation, $validated['message'] ?? null);
        $operation->refresh()->loadMissing('tenantModule.module', 'tenantModule.tenant');

        $notifier->notify(
            'provisioning',
            'critical',
            "Provisioning {$module->name} failed",
            $validated['message'] ?? "Remote provisioning {$module->name} untuk {$tenant->name} ditandai failed.",
            tenant: $tenant,
            notifiable: $operation,
            actionLabel: 'Buka tenant',
            actionUrl: route('central.tenants.show', $tenant),
            payload: [
                'module_key' => $module->key,
                'operation_id' => $operation->getKey(),
                'status' => $operation->status,
            ],
        );

        return back()->with([
            'status' => 'Remote provisioning ditandai failed untuk ditindaklanjuti.',
            'status_module_id' => $module->getKey(),
        ]);
    }

    private function authorizeOperation(
        Tenant $tenant,
        Module $module,
        TenantModuleProvisioningOperation $operation,
    ): void {
        $operation->loadMissing('tenantModule');

        abort_unless(
            $operation->tenantModule
                && $operation->tenantModule->tenant_id === $tenant->getKey()
                && $operation->tenantModule->module_id === $module->getKey(),
            404,
        );
    }
}
