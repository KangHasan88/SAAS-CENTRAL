<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use App\Models\Central\TenantDomain;
use App\Services\Central\TenantLifecycleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantLifecycleController extends Controller
{
    public function verifyDomain(
        Tenant $tenant,
        TenantDomain $domain,
        TenantLifecycleManager $manager,
    ): RedirectResponse {
        abort_unless($domain->tenant_id === $tenant->getKey(), 404);

        $manager->verifyDomain($tenant, $domain);

        return back()->with('status', 'Domain tenant berhasil diverifikasi.');
    }

    public function updateStatus(
        Request $request,
        Tenant $tenant,
        TenantLifecycleManager $manager,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        $manager->setStatus($tenant, $validated['status']);

        return back()->with('status', 'Status tenant berhasil diperbarui.');
    }
}
