<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\TenantModule;
use App\Modules\ModuleDefinitionRegistry;
use App\Services\Central\AuditLogger;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function show(
        Request $request,
        TenantContext $context,
        Module $module,
        ModuleDefinitionRegistry $definitions,
        AuditLogger $audit,
    ): View
    {
        $tenant = $context->tenant();
        $assignment = $request->attributes->get('tenant_module_assignment');
        abort_unless($assignment instanceof TenantModule, 404);
        $assignment->loadMissing(['databaseConnection', 'storage']);
        $definition = $definitions->forModule($module);
        $settings = array_replace_recursive($definition->defaultSettings(), $assignment->settings ?? []);
        $tenantUser = $request->attributes->get('tenant_user');

        $audit->record(
            'tenant.module.viewed',
            $assignment,
            newValues: [
                'module_key' => $module->key,
                'tenant_user_id' => $tenantUser?->getKey(),
                'tenant_user_email' => $tenantUser?->email,
            ],
            tenant: $tenant,
        );

        return view('tenant.modules.show', [
            'tenant' => $tenant,
            'tenantUser' => $tenantUser,
            'module' => $module,
            'assignment' => $assignment,
            'definition' => $definition,
            'transactionSections' => $definition->transactionSections(),
            'settings' => $settings,
        ]);
    }
}
