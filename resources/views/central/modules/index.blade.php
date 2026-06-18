<x-central.layouts.app title="Module Registry">
    <x-slot:topAction><a class="btn" href="{{ route('central.modules.create') }}">Tambah modul</a></x-slot:topAction>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>Modul</th>
                    <th>Status platform</th>
                    <th>Tenant assignment</th>
                    <th>Urutan</th>
                    <th></th>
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
                    <td><a href="{{ route('central.modules.edit', $module) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Belum ada modul.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:18px">{{ $modules->links() }}</div>
    </div>
</x-central.layouts.app>
