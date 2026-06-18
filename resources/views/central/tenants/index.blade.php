<x-central.layouts.app title="Tenant">
    <x-slot:topAction><a class="btn" href="{{ route('central.tenants.create') }}"><i class="bi bi-plus-circle"></i> Tambah tenant</a></x-slot:topAction>
    <div class="card">
        <div class="stat-header">
            <div>
                <h2>Data tenant</h2>
                <div class="muted">Kontrol tenant, domain, provisioning, modul, database, dan storage.</div>
            </div>
            <span class="badge pending">Database Terpisah</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Nama</th><th>Slug</th><th>Status</th><th>Modul</th><th style="width:120px">Aksi</th></tr></thead><tbody>
            @forelse($tenants as $tenant)
                <tr><td><strong>{{ $tenant->name }}</strong></td><td>{{ $tenant->slug }}</td><td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td><td>{{ $tenant->module_assignments_count }}</td><td><div class="actions"><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.show', $tenant) }}" title="Kelola" aria-label="Kelola {{ $tenant->name }}"><i class="bi bi-sliders"></i></a><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.edit', $tenant) }}" title="Edit" aria-label="Edit {{ $tenant->name }}"><i class="bi bi-pencil-square"></i></a></div></td></tr>
            @empty<tr><td colspan="5" class="muted">Belum ada tenant.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div style="margin-top:18px">{{ $tenants->links() }}</div>
    </div>
</x-central.layouts.app>
