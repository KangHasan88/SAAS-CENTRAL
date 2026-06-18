<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Services\Central\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(): View
    {
        return view('central.tenants.index', [
            'tenants' => Tenant::query()
                ->withCount('moduleAssignments')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('central.tenants.create', [
            'modules' => Module::query()->where('is_available', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, TenantManager $manager): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:80', Rule::unique('tenants', 'slug')],
            'host' => [
                'required',
                'lowercase',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                Rule::unique('tenant_domains', 'host'),
            ],
            'timezone' => ['required', 'timezone:all'],
            'modules' => ['array'],
            'modules.*' => ['integer', Rule::exists('modules', 'id')->where('is_available', true)],
        ]);

        $tenant = $manager->create($validated, $validated['modules'] ?? []);

        return redirect()->route('central.tenants.show', $tenant)
            ->with('status', 'Tenant dibuat dalam status pending. Lanjutkan verifikasi domain dan provisioning.');
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load([
            'domains',
            'moduleAssignments.module',
            'moduleAssignments.databaseConnection',
            'moduleAssignments.provisioningOperations.initiatedBy',
            'moduleAssignments.storage',
        ]);

        return view('central.tenants.show', [
            'tenant' => $tenant,
            'modules' => Module::query()->where('is_available', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        $tenant->load('domains');

        return view('central.tenants.edit', [
            'tenant' => $tenant,
            'primaryDomain' => $tenant->domains->firstWhere('is_primary', true),
        ]);
    }

    public function update(Request $request, Tenant $tenant, TenantManager $manager): RedirectResponse
    {
        $primaryDomain = $tenant->domains()->where('is_primary', true)->first();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'alpha_dash:ascii',
                'max:80',
                Rule::unique('tenants', 'slug')->ignore($tenant),
            ],
            'host' => [
                'required',
                'lowercase',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                Rule::unique('tenant_domains', 'host')->ignore($primaryDomain),
            ],
            'timezone' => ['required', 'timezone:all'],
        ]);

        $manager->update($tenant, $validated);

        return redirect()->route('central.tenants.show', $tenant)
            ->with('status', 'Data tenant berhasil diperbarui.');
    }
}
