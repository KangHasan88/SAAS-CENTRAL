<x-central.layouts.app title="Module Registry">
    <x-slot:topAction><a class="btn" href="{{ route('central.modules.create') }}"><i class="bi bi-plus-circle"></i> Tambah modul</a></x-slot:topAction>

    <div class="card filter-card">
        <form method="get" action="{{ route('central.modules.index') }}" class="filter-grid">
            <label class="field">
                <span>Cari modul</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Nama, key, atau deskripsi">
            </label>
            <label class="field">
                <span>Status platform</span>
                <select name="availability">
                    <option value="">Semua status</option>
                    <option value="available" @selected($filters['availability'] === 'available')>Tersedia</option>
                    <option value="unavailable" @selected($filters['availability'] === 'unavailable')>Nonaktif</option>
                </select>
            </label>
            <label class="field">
                <span>Deployment</span>
                <select name="deployment">
                    <option value="">Semua mode</option>
                    <option value="embedded" @selected($filters['deployment'] === 'embedded')>Embedded</option>
                    <option value="remote" @selected($filters['deployment'] === 'remote')>Remote service</option>
                </select>
            </label>
            <label class="field">
                <span>Health remote</span>
                <select name="health">
                    <option value="">Semua health</option>
                    <option value="healthy" @selected($filters['health'] === 'healthy')>Healthy</option>
                    <option value="degraded" @selected($filters['health'] === 'degraded')>Degraded</option>
                    <option value="down" @selected($filters['health'] === 'down')>Down</option>
                    <option value="unknown" @selected($filters['health'] === 'unknown')>Unknown</option>
                </select>
            </label>
            <div class="actions">
                <button class="btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if($filters['q'] !== '' || $filters['availability'] !== '' || $filters['deployment'] !== '' || $filters['health'] !== '')
                    <a class="btn secondary" href="{{ route('central.modules.index') }}">Reset</a>
                @endif
            </div>
        </form>
    </div>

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
                        <th>Deployment</th>
                        <th>Pricing default</th>
                        <th>Tenant assignment</th>
                        <th>Urutan</th>
                        <th class="action-col">Aksi</th>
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
                        <td><span class="badge {{ $module->is_available ? 'active' : 'suspended' }}">{{ $module->is_available ? 'Tersedia' : 'Nonaktif' }}</span></td>
                        <td>
                            <span class="badge {{ $module->isRemote() ? 'pending' : 'ready' }}">{{ $module->isRemote() ? 'Remote' : 'Embedded' }}</span>
                            @if($module->isRemote())
                                <div class="muted">{{ $module->remote_base_url }}</div>
                                <div><span class="badge {{ $module->remoteHealthBadgeClass() }}">{{ $module->remoteHealthLabel() }}</span></div>
                                @if($module->remote_health_checked_at)
                                    <div class="muted">Checked {{ $module->remote_health_checked_at->format('d M Y H:i') }}</div>
                                @endif
                                @if($module->remote_health_message)
                                    <div class="muted">{{ $module->remote_health_message }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ ($module->pricing_model ?? 'flat') === 'free' ? 'ready' : 'pending' }}">{{ $module->pricing_model ?? 'flat' }}</span>
                            <div class="muted">{{ $module->formattedDefaultPrice() }}</div>
                        </td>
                        <td>{{ $module->tenant_assignments_count }}</td>
                        <td>{{ $module->sort_order }}</td>
                        <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.modules.edit', $module) }}" title="Edit" aria-label="Edit {{ $module->name }}"><i class="bi bi-pencil-square"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-grid"></i><strong>{{ $filters['q'] !== '' || $filters['availability'] !== '' ? 'Modul tidak ditemukan' : 'Belum ada modul' }}</strong><span>{{ $filters['q'] !== '' || $filters['availability'] !== '' ? 'Ubah filter untuk melihat modul lain.' : 'Tambahkan modul pertama untuk mulai membangun katalog tenant.' }}</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $modules->links() }}</div>
    </div>
</x-central.layouts.app>
