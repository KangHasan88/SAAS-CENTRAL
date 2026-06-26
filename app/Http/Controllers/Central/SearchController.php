<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Models\Central\Module;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use App\Models\Central\TenantUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'scope' => ['nullable', 'in:all,tenants,invoices,modules,payments,tenant_users'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));
        $scope = $validated['scope'] ?? 'all';
        $canSearch = mb_strlen($query) >= 2;
        $likeQuery = $canSearch ? '%'.addcslashes($query, '%_\\').'%' : '';

        $tenants = $canSearch && in_array($scope, ['all', 'tenants'], true)
            ? $this->tenantResults($likeQuery)
            : collect();
        $invoices = $canSearch && in_array($scope, ['all', 'invoices'], true)
            ? $this->invoiceResults($likeQuery)
            : collect();
        $modules = $canSearch && in_array($scope, ['all', 'modules'], true)
            ? $this->moduleResults($likeQuery)
            : collect();
        $payments = $canSearch && in_array($scope, ['all', 'payments'], true)
            ? $this->paymentResults($likeQuery)
            : collect();
        $tenantUsers = $canSearch && in_array($scope, ['all', 'tenant_users'], true)
            ? $this->tenantUserResults($likeQuery)
            : collect();

        return view('central.search.index', [
            'query' => $query,
            'scope' => $scope,
            'canSearch' => $canSearch,
            'resultCounts' => [
                'tenants' => $tenants->count(),
                'invoices' => $invoices->count(),
                'modules' => $modules->count(),
                'payments' => $payments->count(),
                'tenant_users' => $tenantUsers->count(),
            ],
            'tenants' => $tenants,
            'invoices' => $invoices,
            'modules' => $modules,
            'payments' => $payments,
            'tenantUsers' => $tenantUsers,
        ]);
    }

    private function tenantResults(string $likeQuery)
    {
        return Tenant::query()
            ->with(['domains' => fn ($builder) => $builder->where('is_primary', true)])
            ->where(function (Builder $builder) use ($likeQuery): void {
                $builder
                    ->where('name', 'like', $likeQuery)
                    ->orWhere('slug', 'like', $likeQuery)
                    ->orWhereHas('domains', fn (Builder $domain) => $domain->where('host', 'like', $likeQuery));
            })
            ->latest()
            ->limit(8)
            ->get();
    }

    private function invoiceResults(string $likeQuery)
    {
        return Invoice::query()
            ->with('tenant')
            ->where(function (Builder $builder) use ($likeQuery): void {
                $builder
                    ->where('number', 'like', $likeQuery)
                    ->orWhereHas('tenant', fn (Builder $tenant) => $tenant
                        ->where('name', 'like', $likeQuery)
                        ->orWhere('slug', 'like', $likeQuery));
            })
            ->latest('issued_on')
            ->limit(8)
            ->get();
    }

    private function moduleResults(string $likeQuery)
    {
        return Module::query()
            ->where(function (Builder $builder) use ($likeQuery): void {
                $builder
                    ->where('key', 'like', $likeQuery)
                    ->orWhere('name', 'like', $likeQuery)
                    ->orWhere('description', 'like', $likeQuery);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(8)
            ->get();
    }

    private function paymentResults(string $likeQuery)
    {
        return Payment::query()
            ->with(['tenant', 'invoice'])
            ->where(function (Builder $builder) use ($likeQuery): void {
                $builder
                    ->where('reference', 'like', $likeQuery)
                    ->orWhere('method', 'like', $likeQuery)
                    ->orWhereHas('tenant', fn (Builder $tenant) => $tenant
                        ->where('name', 'like', $likeQuery)
                        ->orWhere('slug', 'like', $likeQuery))
                    ->orWhereHas('invoice', fn (Builder $invoice) => $invoice->where('number', 'like', $likeQuery));
            })
            ->latest('received_at')
            ->limit(8)
            ->get();
    }

    private function tenantUserResults(string $likeQuery)
    {
        return TenantUser::query()
            ->with('tenant')
            ->where(function (Builder $builder) use ($likeQuery): void {
                $builder
                    ->where('name', 'like', $likeQuery)
                    ->orWhere('email', 'like', $likeQuery)
                    ->orWhereHas('tenant', fn (Builder $tenant) => $tenant
                        ->where('name', 'like', $likeQuery)
                        ->orWhere('slug', 'like', $likeQuery));
            })
            ->latest()
            ->limit(8)
            ->get();
    }
}
