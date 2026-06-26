<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Services\Central\TenantDefaultDomain;
use App\Services\Central\TenantManager;
use App\Services\Central\TenantReservedNamePolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'active', 'suspended'])],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');

        return view('central.tenants.index', [
            'tenants' => Tenant::query()
                ->withCount('moduleAssignments')
                ->when($search !== '', function ($query) use ($escapedSearch): void {
                    $query->where(function ($query) use ($escapedSearch): void {
                        $query->where('name', 'like', "%{$escapedSearch}%")
                            ->orWhere('slug', 'like', "%{$escapedSearch}%")
                            ->orWhereHas('domains', fn ($domainQuery) => $domainQuery->where('host', 'like', "%{$escapedSearch}%"));
                    });
                })
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => ['q' => $search, 'status' => $filters['status'] ?? ''],
        ]);
    }

    public function create(TenantDefaultDomain $defaultDomain): View
    {
        return view('central.tenants.create', [
            'modules' => Module::query()->where('is_available', true)->orderBy('sort_order')->get(),
            'baseDomain' => $defaultDomain->baseDomain(),
        ]);
    }

    public function store(
        Request $request,
        TenantManager $manager,
        TenantDefaultDomain $defaultDomain,
        TenantReservedNamePolicy $reservedNames,
    ): RedirectResponse {
        $hostRequired = $defaultDomain->baseDomain() === null;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'alpha_dash:ascii',
                'max:80',
                Rule::notIn($reservedNames->slugs()),
                Rule::unique('tenants', 'slug'),
            ],
            'host' => [
                $hostRequired ? 'required' : 'nullable',
                'lowercase',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                Rule::unique('tenant_domains', 'host'),
                function (string $attribute, mixed $value, \Closure $fail) use ($reservedNames): void {
                    $reason = $reservedNames->reservedHostReason(is_string($value) ? $value : null);

                    if ($reason !== null) {
                        $fail($reason);
                    }
                },
            ],
            'timezone' => ['required', 'timezone:all'],
            'segment' => ['nullable', Rule::in(['umkm', 'enterprise'])],
            'billing_profile' => ['nullable', Rule::in(['assisted_digitalization', 'enterprise_standard'])],
            'customer_type' => ['nullable', Rule::in(['company', 'individual'])],
            'tax_treatment' => ['nullable', Rule::in(['standard', 'non_pkp', 'non_taxable', 'exempt'])],
            'tax_identifier' => ['nullable', 'string', 'max:80'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'modules' => ['array'],
            'modules.*' => ['integer', Rule::exists('modules', 'id')->where('is_available', true)],
        ]);
        $validated = $this->normalizeBillingProfile($validated);
        $validated['host'] = filled($validated['host'] ?? null)
            ? $validated['host']
            : $defaultDomain->forSlug($validated['slug']);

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
            'users',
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

    public function update(
        Request $request,
        Tenant $tenant,
        TenantManager $manager,
        TenantReservedNamePolicy $reservedNames,
    ): RedirectResponse {
        $primaryDomain = $tenant->domains()->where('is_primary', true)->first();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'alpha_dash:ascii',
                'max:80',
                Rule::notIn($reservedNames->slugs()),
                Rule::unique('tenants', 'slug')->ignore($tenant),
            ],
            'host' => [
                'required',
                'lowercase',
                'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                Rule::unique('tenant_domains', 'host')->ignore($primaryDomain),
                function (string $attribute, mixed $value, \Closure $fail) use ($reservedNames): void {
                    $reason = $reservedNames->reservedHostReason(is_string($value) ? $value : null);

                    if ($reason !== null) {
                        $fail($reason);
                    }
                },
            ],
            'timezone' => ['required', 'timezone:all'],
            'segment' => ['nullable', Rule::in(['umkm', 'enterprise'])],
            'billing_profile' => ['nullable', Rule::in(['assisted_digitalization', 'enterprise_standard'])],
            'customer_type' => ['nullable', Rule::in(['company', 'individual'])],
            'tax_treatment' => ['nullable', Rule::in(['standard', 'non_pkp', 'non_taxable', 'exempt'])],
            'tax_identifier' => ['nullable', 'string', 'max:80'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
        ]);
        $validated = $this->normalizeBillingProfile($validated, $tenant);

        $manager->update($tenant, $validated);

        return redirect()->route('central.tenants.show', $tenant)
            ->with('status', 'Data tenant berhasil diperbarui.');
    }

    private function normalizeBillingProfile(array $validated, ?Tenant $tenant = null): array
    {
        $segment = $validated['segment'] ?? $tenant?->segment ?? 'enterprise';
        $profile = $validated['billing_profile'] ?? null;

        if ($profile === 'assisted_digitalization') {
            $segment = 'umkm';
        } elseif ($profile === 'enterprise_standard') {
            $segment = 'enterprise';
        } else {
            $profile = $segment === 'umkm' ? 'assisted_digitalization' : 'enterprise_standard';
        }

        $validated['segment'] = $segment;
        $validated['billing_profile'] = $profile;

        return $validated;
    }
}
