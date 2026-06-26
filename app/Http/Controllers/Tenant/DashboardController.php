<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Tenant\ModuleLaunchResolver;
use App\Services\Tenant\TenantModuleEntitlement;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        TenantContext $context,
        ModuleLaunchResolver $launchResolver,
        TenantModuleEntitlement $entitlement,
    ): View
    {
        $tenant = $context->tenant();

        $modules = $entitlement->readyAssignmentsForTenant($tenant);

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'tenantUser' => $request->attributes->get('tenant_user'),
            'launchResolver' => $launchResolver,
            'modules' => $modules,
            'moduleAccess' => $modules->mapWithKeys(fn ($assignment): array => [
                $assignment->getKey() => $entitlement->decision($tenant, $assignment->module),
            ]),
        ]);
    }
}
