<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use App\Models\Central\TenantUser;
use App\Services\Central\TenantUserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantUserController extends Controller
{
    public function index(Request $request, Tenant $tenant): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['invited', 'active', 'suspended'])],
            'role' => ['nullable', Rule::in(['tenant_admin', 'manager', 'member'])],
        ]);

        $users = $tenant->users()
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(function ($query) use ($like): void {
                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('profile->role', $role))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('central.tenants.users.index', [
            'tenant' => $tenant,
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    public function create(Tenant $tenant): View
    {
        return view('central.tenants.users.create', ['tenant' => $tenant]);
    }

    public function editPassword(Tenant $tenant, TenantUser $tenantUser): View
    {
        abort_unless($tenantUser->tenant_id === $tenant->getKey(), 404);

        return view('central.tenants.users.password', [
            'tenant' => $tenant,
            'tenantUser' => $tenantUser,
        ]);
    }

    public function store(Request $request, Tenant $tenant, TenantUserManager $manager): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('tenant_users', 'email')->where('tenant_id', $tenant->getKey()),
            ],
            'role' => ['required', Rule::in(['tenant_admin', 'manager', 'member'])],
            'temporary_password' => ['nullable', 'string', 'min:12', 'max:128', 'confirmed'],
            'activate_now' => ['boolean'],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'profile' => ['role' => $validated['role']],
        ];

        if (! empty($validated['temporary_password'])) {
            $attributes['password'] = $validated['temporary_password'];
        }

        $tenantUser = $manager->invite($tenant, $attributes);

        if ($request->boolean('activate_now')) {
            $manager->activate($tenantUser);
        }

        return redirect()->route('central.tenants.users.index', $tenant)
            ->with('status', $request->boolean('activate_now')
                ? 'User tenant berhasil didaftarkan dan diaktifkan.'
                : 'User tenant berhasil didaftarkan dalam status invited.');
    }

    public function updateStatus(
        Request $request,
        Tenant $tenant,
        TenantUser $tenantUser,
        TenantUserManager $manager,
    ): RedirectResponse {
        abort_unless($tenantUser->tenant_id === $tenant->getKey(), 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        $manager->setStatus($tenantUser, $validated['status']);

        return back()->with('status', $validated['status'] === 'active'
            ? 'User tenant berhasil diaktifkan.'
            : 'User tenant berhasil disuspend.');
    }

    public function updatePassword(
        Request $request,
        Tenant $tenant,
        TenantUser $tenantUser,
        TenantUserManager $manager,
    ): RedirectResponse {
        abort_unless($tenantUser->tenant_id === $tenant->getKey(), 404);
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
        ]);

        $manager->setPassword($tenantUser, $validated['password']);

        return redirect()->route('central.tenants.users.index', $tenant)
            ->with('status', 'Password tenant user berhasil direset. User wajib mengganti password saat login tenant pertama kali.');
    }
}
