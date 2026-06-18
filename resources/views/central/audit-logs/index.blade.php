<x-central.layouts.app title="Audit Log">
    <div class="card" style="margin-bottom:20px">
        <form method="get" action="{{ route('central.audit-logs.index') }}" class="form-grid">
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
            <div class="field" style="align-self:end"><button class="btn" type="submit">Filter</button></div>
        </form>
    </div>

    <div class="card">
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
                <tr><td colspan="6" class="muted">Belum ada audit log.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:18px">{{ $logs->links() }}</div>
    </div>
</x-central.layouts.app>
