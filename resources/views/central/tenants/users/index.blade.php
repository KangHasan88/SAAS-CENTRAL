<x-central.layouts.app :title="'User Tenant: '.$tenant->name">
    <x-slot:topAction><div class="actions"><a class="btn secondary" href="{{ route('central.tenants.show', $tenant) }}"><i class="bi bi-arrow-left"></i> Kembali</a><a class="btn" href="{{ route('central.tenants.users.create', $tenant) }}"><i class="bi bi-person-plus"></i> Tambah user</a></div></x-slot:topAction>

    <form method="get" class="card filter-card">
        <div class="filter-grid">
            <label class="field">
                <span>Cari user</span>
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau email">
            </label>
            <label class="field">
                <span>Status</span>
                <select name="status">
                    <option value="">Semua status</option>
                    <option value="invited" @selected(($filters['status'] ?? '') === 'invited')>Invited</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspended</option>
                </select>
            </label>
            <label class="field">
                <span>Peran</span>
                <select name="role">
                    <option value="">Semua peran</option>
                    <option value="tenant_admin" @selected(($filters['role'] ?? '') === 'tenant_admin')>Tenant Admin</option>
                    <option value="manager" @selected(($filters['role'] ?? '') === 'manager')>Manager</option>
                    <option value="member" @selected(($filters['role'] ?? '') === 'member')>Member</option>
                </select>
            </label>
            <div class="actions">
                <button class="btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="section-header">
            <div><h2 class="section-title">User tenant</h2><p class="section-subtitle">Kelola registry user, peran awal, aktivasi, dan penghentian akses untuk tenant ini.</p></div>
            <span class="badge">{{ $users->total() }} user</span>
        </div>
        <div class="form-note spaced"><i class="bi bi-shield-lock"></i> User disimpan dalam scope {{ $tenant->name }}. Credential tenant bisa disiapkan dari Central, tetapi login tenant baru dibuka setelah autentikasi tenant aktif.</div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Credential</th><th>Terakhir diperbarui</th><th class="action-col wide">Aksi</th></tr></thead>
                <tbody>
                @forelse($users as $tenantUser)
                    <tr>
                        <td><strong>{{ $tenantUser->name }}</strong></td>
                        <td>{{ $tenantUser->email }}</td>
                        <td>{{ str($tenantUser->profile['role'] ?? 'member')->replace('_', ' ')->title() }}</td>
                        <td><span class="badge {{ $tenantUser->status === 'invited' ? 'pending' : $tenantUser->status }}">{{ $tenantUser->status === 'invited' ? 'Invited' : ($tenantUser->status === 'active' ? 'Aktif' : 'Suspended') }}</span></td>
                        <td>
                            @if($tenantUser->password_set_at)
                                <span class="badge ready">Siap</span>
                                @if($tenantUser->password_must_be_changed)<div class="muted">Wajib ganti</div>@endif
                            @else
                                <span class="badge missing">Belum ada</span>
                            @endif
                        </td>
                        <td>{{ $tenantUser->updated_at->timezone($tenant->timezone)->format('d M Y H:i') }}</td>
                        <td>
                            <div class="actions">
                            <a class="btn secondary" href="{{ route('central.tenants.users.password.edit', [$tenant, $tenantUser]) }}"><i class="bi bi-key"></i> Password</a>
                            @if($tenantUser->status === 'active')
                                <form method="post" action="{{ route('central.tenants.users.status.update', [$tenant, $tenantUser]) }}" data-submit-once onsubmit="return confirm('Suspend akses {{ $tenantUser->name }}?')">@csrf @method('put')<input type="hidden" name="status" value="suspended"><button class="btn danger" type="submit" data-loading-text="Memproses..."><i class="bi bi-pause-circle"></i> Suspend</button></form>
                            @else
                                <form method="post" action="{{ route('central.tenants.users.status.update', [$tenant, $tenantUser]) }}" data-submit-once>@csrf @method('put')<input type="hidden" name="status" value="active"><button class="btn" type="submit" data-loading-text="Mengaktifkan..."><i class="bi bi-check-circle"></i> Aktifkan</button></form>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-people"></i><strong>Belum ada user tenant</strong><span>{{ array_filter($filters ?? []) ? 'Tidak ada user yang cocok dengan filter ini.' : 'Tambahkan user pertama untuk menyiapkan administrator tenant.' }}</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $users->links() }}</div>
    </div>
</x-central.layouts.app>
