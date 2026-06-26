<x-central.layouts.app title="Audit Log">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-shield-check"></i></div><span class="badge">Total</span></div>
            <div class="stat-value">{{ $summary['total'] }}</div>
            <div class="stat-label">Audit log tersimpan</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-building"></i></div><span class="badge">Central</span></div>
            <div class="stat-value">{{ $summary['central'] }}</div>
            <div class="stat-label">Aktivitas platform</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-person-workspace"></i></div><span class="badge pending">Tenant</span></div>
            <div class="stat-value">{{ $summary['tenant'] }}</div>
            <div class="stat-label">Aktivitas tenant/user</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-calendar-event"></i></div><span class="badge ready">Hari ini</span></div>
            <div class="stat-value">{{ $summary['today'] }}</div>
            <div class="stat-label">Event tercatat hari ini</div>
        </div>
    </div>

    <div class="card filter-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filter Audit Log</h2>
                <p class="section-subtitle">Cari aktivitas berdasarkan kata kunci, event, tenant, actor, dan request.</p>
            </div>
            <div class="actions">
                <a class="btn secondary" href="{{ route('central.audit-logs.export', array_filter($filters, fn ($value) => $value !== null && $value !== '')) }}"><i class="bi bi-download"></i> Export CSV</a>
            @if(($filters['q'] ?? '') !== '' || ($filters['scope'] ?? '') !== '' || ($filters['event'] ?? null) || ($filters['tenant_id'] ?? null) || ($filters['date_from'] ?? null) || ($filters['date_to'] ?? null) || ($filters['per_page'] ?? null))
                <a class="dms-btn dms-btn-outline" href="{{ route('central.audit-logs.index') }}"><i class="bi bi-x-circle"></i> Reset</a>
            @endif
            </div>
        </div>
        <form method="get" action="{{ route('central.audit-logs.index') }}" class="filter-grid">
            <label class="field">
                <span>Cari aktivitas</span>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Event, actor, tenant, request">
            </label>
            <label class="field">
                <span>Scope</span>
                <select name="scope">
                    <option value="">Semua scope</option>
                    <option value="central" @selected(($filters['scope'] ?? '') === 'central')>Central</option>
                    <option value="tenant" @selected(($filters['scope'] ?? '') === 'tenant')>Tenant</option>
                </select>
            </label>
            <label class="field">
                <span>Event</span>
                <select name="event">
                    <option value="">Semua event</option>
                    @foreach($events as $event)
                        <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>Tenant</span>
                <select name="tenant_id">
                    <option value="">Semua tenant</option>
                    @foreach($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected(($filters['tenant_id'] ?? '') === $tenant->id)>{{ $tenant->name }} - {{ $tenant->slug }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>Dari tanggal</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </label>
            <label class="field">
                <span>Sampai tanggal</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </label>
            <label class="field">
                <span>Tampil</span>
                <select name="per_page">
                    @foreach([30, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 30) === $size)>{{ $size }} log</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Riwayat Aktivitas</h2>
                <p class="section-subtitle">Audit trail perubahan Central, tenant, modul, dan provisioning.</p>
            </div>
            <span class="badge">{{ $logs->total() }} log</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Event</th>
                        <th>Tenant</th>
                        <th>Actor</th>
                        <th>Subject</th>
                        <th>Request</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->timezone(config('app.timezone'))->format('d M Y H:i:s') }}</td>
                        <td>
                            <span class="badge {{ $log->scopeBadgeClass() }}">{{ $log->scopeLabel() }}</span>
                            <div class="muted">{{ $log->event }}</div>
                        </td>
                        <td>{{ $log->tenant?->name ?? '-' }}</td>
                        <td>
                            {{ $log->actorLabel() }}
                            @if($log->actorMeta())<div class="muted">{{ $log->actorMeta() }}</div>@endif
                        </td>
                        <td>
                            <div>{{ class_basename($log->auditable_type) }}</div>
                            <div class="muted">{{ $log->auditable_id }}</div>
                        </td>
                        <td>
                            <div class="muted">{{ $log->ip_address ?? '-' }}</div>
                            @if($log->request_id)<div class="muted">{{ $log->request_id }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="bi bi-shield-check"></i>
                                <strong>{{ ($filters['q'] ?? '') !== '' || ($filters['scope'] ?? '') !== '' || ($filters['event'] ?? null) || ($filters['tenant_id'] ?? null) || ($filters['date_from'] ?? null) || ($filters['date_to'] ?? null) || ($filters['per_page'] ?? null) ? 'Audit log tidak ditemukan' : 'Belum ada audit log' }}</strong>
                                <div>{{ ($filters['q'] ?? '') !== '' || ($filters['scope'] ?? '') !== '' || ($filters['event'] ?? null) || ($filters['tenant_id'] ?? null) || ($filters['date_from'] ?? null) || ($filters['date_to'] ?? null) || ($filters['per_page'] ?? null) ? 'Ubah filter untuk melihat aktivitas lain.' : 'Aktivitas Central akan muncul di sini setelah ada perubahan data.' }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $logs->links() }}</div>
    </div>
</x-central.layouts.app>
