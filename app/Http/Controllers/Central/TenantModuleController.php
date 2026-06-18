<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Services\Central\TenantModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantModuleController extends Controller
{
    public function update(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleManager $manager,
    ): RedirectResponse {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);
        $manager->setEnabled($tenant, $module, $validated['enabled']);

        return back()->with('status', $validated['enabled'] ? 'Modul diaktifkan.' : 'Modul dinonaktifkan.');
    }
}
