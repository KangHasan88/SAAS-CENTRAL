<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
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

        return back()->with('status', 'Database dan storage modul selesai diprovisioning.');
    }
}
