<x-central.layouts.app title="Tenant">
    <x-slot:topAction><a class="btn" href="{{ route('central.tenants.create') }}">Tambah tenant</a></x-slot:topAction>
    <div class="card">
        <table class="table"><thead><tr><th>Nama</th><th>Slug</th><th>Status</th><th>Modul</th><th></th></tr></thead><tbody>
        @forelse($tenants as $tenant)
            <tr><td>{{ $tenant->name }}</td><td>{{ $tenant->slug }}</td><td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td><td>{{ $tenant->module_assignments_count }}</td><td><a href="{{ route('central.tenants.show', $tenant) }}">Kelola</a></td></tr>
        @empty<tr><td colspan="5" class="muted">Belum ada tenant.</td></tr>@endforelse
        </tbody></table>
        <div style="margin-top:18px">{{ $tenants->links() }}</div>
    </div>
</x-central.layouts.app>
