<x-central.layouts.app title="Dashboard">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-building"></i></div><span class="badge">Tenant</span></div>
            <div class="stat-value">{{ $tenantCount }}</div>
            <div class="stat-label">Total tenant terdaftar</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-check-circle"></i></div><span class="badge active">Aktif</span></div>
            <div class="stat-value">{{ $activeTenantCount }}</div>
            <div class="stat-label">Tenant aktif</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-toggles"></i></div><span class="badge">Toggle</span></div>
            <div class="stat-value">{{ $moduleCount }}</div>
            <div class="stat-label">Modul tersedia</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-database-check"></i></div><span class="badge pending">Terpisah</span></div>
            <div class="stat-value">{{ $enabledModuleCount }}</div>
            <div class="stat-label">Entitlement aktif</div>
        </div>
    </div>
    <div class="card" style="margin-top:20px">
        <div class="stat-header">
            <div>
                <h2>Tenant terbaru</h2>
                <div class="muted">Ringkasan tenant yang baru dibuat di Central.</div>
            </div>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Tenant</th><th>Slug</th><th>Status</th><th style="width:120px">Aksi</th></tr></thead><tbody>
            @forelse($recentTenants as $tenant)
                <tr><td><strong>{{ $tenant->name }}</strong></td><td>{{ $tenant->slug }}</td><td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td><td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.show', $tenant) }}" title="Detail"><i class="bi bi-sliders"></i></a></td></tr>
            @empty<tr><td colspan="4" class="muted">Belum ada tenant.</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
</x-central.layouts.app>
