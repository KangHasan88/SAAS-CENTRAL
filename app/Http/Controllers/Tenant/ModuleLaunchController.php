<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\TenantModule;
use App\Services\Central\AuditLogger;
use App\Services\Tenant\ModuleLaunchResolver;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ModuleLaunchController extends Controller
{
    public function __invoke(
        Request $request,
        TenantContext $context,
        Module $module,
        ModuleLaunchResolver $launchResolver,
        AuditLogger $audit,
    ): RedirectResponse {
        $assignment = $request->attributes->get('tenant_module_assignment');
        abort_unless($assignment instanceof TenantModule, 404);
        $assignment->loadMissing(['databaseConnection', 'storage', 'module']);

        $tenantUser = $request->attributes->get('tenant_user');

        if ($module->isRemote()) {
            $remoteUrl = $launchResolver->remoteUrl($assignment, $tenantUser);
            $launchRequestId = $request->headers->get('X-Request-Id') ?: (string) Str::uuid();

            $audit->record(
                'tenant.remote_module.launched',
                $assignment,
                newValues: [
                    'module_key' => $module->key,
                    'module_name' => $module->name,
                    'tenant_user_id' => $tenantUser?->getKey(),
                    'tenant_user_email' => $tenantUser?->email,
                    'tenant_user_role' => $tenantUser?->role(),
                    'deployment_mode' => 'remote',
                    'launch_request_id' => $launchRequestId,
                    'remote_base_url' => $module->remote_base_url,
                    'remote_launch_path' => $module->remote_launch_path,
                ],
                tenant: $context->tenant(),
            );

            return redirect()->away($remoteUrl);
        }

        return redirect()->route('tenant.modules.show', $module);
    }
}
