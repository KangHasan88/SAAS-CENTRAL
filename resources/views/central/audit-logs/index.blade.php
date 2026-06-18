<x-central.layouts.app title="Audit Log">
    <div class="card" style="margin-bottom:20px">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filter Audit Log</h2>
                <p class="section-subtitle">Cari aktivitas berdasarkan event dan tenant.</p>
            </div>
            @if(($filters['event'] ?? null) || ($filters['tenant_id'] ?? null))
                <a class="dms-btn dms-btn-outline" href="{{ route('central.audit-logs.index') }}"><i class="bi bi-x-circle"></i> Reset</a>
            @endif
        </div>
        <form method="get" action="{{ route('central.audit-logs.index') }}" class="filter-grid">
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
                        <option value="{{ $tenant->id }}" @selected(($filters['tenant_id'] ?? '') === $tenant->id)>{{ $tenant->name }} · {{ $tenant->slug }}</option>
                    @endforeach
                </select>
            </label>
            <div class="actions" style="align-self:end; justify-content:flex-end">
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
                        <td><span class="badge">{{ $log->event }}</span></td>
                        <td>{{ $log->tenant?->name ?? '-' }}</td>
                        <td>{{ $log->actor?->email ?? 'system' }}</td>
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
                                <strong>Belum ada audit log</strong>
                                <div>Aktivitas Central akan muncul di sini setelah ada perubahan data.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:18px">{{ $logs->links() }}</div>
    </div>
</x-central.layouts.app>
