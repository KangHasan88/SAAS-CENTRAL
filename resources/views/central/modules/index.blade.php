<x-central.layouts.app title="Module Registry">
    <x-slot:topAction><a class="btn" href="{{ route('central.modules.create') }}"><i class="bi bi-plus-circle"></i> Tambah modul</a></x-slot:topAction>

    <div class="card">
        <div class="stat-header">
            <div>
                <h2>Katalog modul</h2>
                <div class="muted">Registry modul yang bisa dipakai tenant, termasuk modul baru di luar contoh awal.</div>
            </div>
            <span class="badge">Feature Toggle</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Modul</th>
                        <th>Status platform</th>
                        <th>Tenant assignment</th>
                        <th>Urutan</th>
                        <th style="width:120px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($modules as $module)
                    <tr>
                        <td>
                            <strong>{{ $module->name }}</strong>
                            <div class="muted">{{ $module->key }}</div>
                            @if($module->description)<div class="muted">{{ $module->description }}</div>@endif
                        </td>
                        <td><span class="badge {{ $module->is_available ? 'active' : 'suspended' }}">{{ $module->is_available ? 'available' : 'disabled' }}</span></td>
                        <td>{{ $module->tenant_assignments_count }}</td>
                        <td>{{ $module->sort_order }}</td>
                        <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.modules.edit', $module) }}" title="Edit"><i class="bi bi-pencil-square"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada modul.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:18px">{{ $modules->links() }}</div>
    </div>
</x-central.layouts.app>
