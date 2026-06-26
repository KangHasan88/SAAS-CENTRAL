<x-central.layouts.app title="Tenant">
    <x-slot:topAction><a class="btn" href="{{ route('central.tenants.create') }}"><i class="bi bi-plus-circle"></i> Tambah tenant</a></x-slot:topAction>
    <div class="card filter-card">
        <form method="get" action="{{ route('central.tenants.index') }}" class="filter-grid">
            <label class="field">
                <span>Cari tenant</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Nama, slug, atau domain">
            </label>
            <label class="field">
                <span>Status lifecycle</span>
                <select name="status">
                    <option value="">Semua status</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="suspended" @selected($filters['status'] === 'suspended')>Suspended</option>
                </select>
            </label>
            <div class="actions"><button class="btn" type="submit"><i class="bi bi-search"></i> Terapkan</button>@if($filters['q'] !== '' || $filters['status'] !== '')<a class="btn secondary" href="{{ route('central.tenants.index') }}">Reset</a>@endif</div>
        </form>
    </div>
    <div class="card">
        <div class="stat-header">
            <div>
                <h2>Data tenant</h2>
                <div class="muted">Kontrol tenant, domain, provisioning, modul, database, dan storage.</div>
            </div>
            <span class="badge pending">Database Terpisah</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Tenant</th><th>Domain</th><th>Status</th><th>Billing</th><th>Readiness</th><th class="action-col">Aksi</th></tr></thead><tbody>
            @forelse($tenants as $tenant)
                @php($primaryDomain = $tenant->domains->first())
                <tr>
                    <td><strong>{{ $tenant->name }}</strong><div class="muted">{{ $tenant->slug }}</div></td>
                    <td>
                        <strong>{{ $primaryDomain?->host ?? 'Belum ada domain' }}</strong>
                        <div class="muted">{{ $primaryDomain?->verified_at ? 'verified' : 'belum verified' }}</div>
                    </td>
                    <td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td>
                    <td><strong>{{ strtoupper($tenant->segment ?? 'enterprise') }}</strong><div class="muted">{{ str_replace('_', ' ', $tenant->billing_profile ?? 'enterprise_standard') }}</div></td>
                    <td>
                        <div class="tenant-readiness-mini">
                            <span><i class="bi bi-grid"></i> {{ $tenant->ready_modules_count }}/{{ $tenant->enabled_modules_count }} modul siap</span>
                            <span><i class="bi bi-people"></i> {{ $tenant->active_users_count }} user aktif</span>
                        </div>
                    </td>
                    <td><div class="actions"><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.show', $tenant) }}" title="Kelola" aria-label="Kelola {{ $tenant->name }}"><i class="bi bi-sliders"></i></a><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.edit', $tenant) }}" title="Edit" aria-label="Edit {{ $tenant->name }}"><i class="bi bi-pencil-square"></i></a></div></td>
                </tr>
            @empty<tr><td colspan="6"><div class="empty-state"><i class="bi bi-building"></i><strong>{{ $filters['q'] !== '' || $filters['status'] !== '' ? 'Tenant tidak ditemukan' : 'Belum ada tenant' }}</strong><span>{{ $filters['q'] !== '' || $filters['status'] !== '' ? 'Ubah kata kunci atau reset filter untuk melihat data lain.' : 'Tambahkan tenant pertama untuk memulai registry.' }}</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="pagination-row">{{ $tenants->links() }}</div>
    </div>
</x-central.layouts.app>
