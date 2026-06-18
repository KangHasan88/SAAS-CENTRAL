<x-central.layouts.app title="Dashboard">
    <div class="grid">
        <div class="card metric"><span class="muted">Total tenant</span><strong>{{ $tenantCount }}</strong></div>
        <div class="card metric"><span class="muted">Tenant aktif</span><strong>{{ $activeTenantCount }}</strong></div>
        <div class="card metric"><span class="muted">Modul tersedia</span><strong>{{ $moduleCount }}</strong></div>
        <div class="card metric"><span class="muted">Entitlement aktif</span><strong>{{ $enabledModuleCount }}</strong></div>
    </div>
    <div class="card" style="margin-top:20px">
        <h2>Tenant terbaru</h2>
        <table class="table"><thead><tr><th>Tenant</th><th>Slug</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($recentTenants as $tenant)
            <tr><td>{{ $tenant->name }}</td><td>{{ $tenant->slug }}</td><td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td><td><a href="{{ route('central.tenants.show', $tenant) }}">Detail</a></td></tr>
        @empty<tr><td colspan="4" class="muted">Belum ada tenant.</td></tr>@endforelse
        </tbody></table>
    </div>
</x-central.layouts.app>
