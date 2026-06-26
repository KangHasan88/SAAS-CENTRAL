<x-central.layouts.app title="Notification Center">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-bell"></i></div><span class="badge pending">Unread</span></div>
            <div class="stat-value">{{ $unreadCount }}</div>
            <div class="stat-label">Notification belum dibaca</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-exclamation-octagon"></i></div><span class="badge missing">Critical</span></div>
            <div class="stat-value">{{ $criticalCount }}</div>
            <div class="stat-label">{{ $warningCount }} warning perlu dipantau</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-funnel"></i></div><span class="badge">Filter</span></div>
            <div class="stat-value">{{ $filteredTotal }}</div>
            <div class="stat-label">{{ $readCount }} read, {{ $categories->count() }} kategori</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-clock-history"></i></div><span class="badge {{ $oldestUnreadAt ? 'pending' : 'ready' }}">SLA</span></div>
            <div class="stat-value metric-value">{{ $oldestUnreadAt ? $oldestUnreadAt->diffForHumans(null, true) : 'Clear' }}</div>
            <div class="stat-label">Umur unread tertua</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Notification inbox</h2>
                <div class="muted">Log internal untuk event penting SaaS: billing, provisioning, remote health, security, dan tenant setup.</div>
            </div>
            <div class="toolbar">
                <a class="btn secondary" href="{{ route('central.notifications.export', array_filter($filters)) }}"><i class="bi bi-download"></i> Export CSV</a>
                <form method="post" action="{{ route('central.notifications.backfill') }}" data-submit-once>
                    @csrf
                    <input type="hidden" name="mode" value="preview">
                    <button class="btn secondary" type="submit" data-loading-text="Scanning..."><i class="bi bi-search"></i> Preview scan</button>
                </form>
                <form method="post" action="{{ route('central.notifications.backfill') }}" data-submit-once>
                    @csrf
                    <input type="hidden" name="mode" value="apply">
                    <button class="btn" type="submit" data-loading-text="Backfill..."><i class="bi bi-arrow-repeat"></i> Backfill notification</button>
                </form>
                <form method="post" action="{{ route('central.notifications.read-filtered') }}" data-submit-once>
                    @csrf
                    @method('put')
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    <input type="hidden" name="severity" value="{{ $filters['severity'] }}">
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
                    <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
                    <button class="btn secondary" type="submit" data-loading-text="Updating..."><i class="bi bi-check2-all"></i> Tandai read</button>
                </form>
            </div>
        </div>
        <div class="info-callout">
            <i class="bi bi-info-circle"></i>
            <div><strong>Backfill aman diulang.</strong> Preview scan hanya membaca kondisi operasional. Tombol Tandai read mengikuti filter cari, severity, category, dan tanggal yang sedang aktif.</div>
        </div>
        <form method="get" action="{{ route('central.notifications.index') }}" class="filter-grid section-gap-sm">
            <label class="field">
                <span>Cari</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Judul, pesan, tenant">
            </label>
            <label class="field">
                <span>Status</span>
                <select name="status">
                    <option value="">Semua status</option>
                    <option value="unread" @selected($filters['status'] === 'unread')>Unread</option>
                    <option value="read" @selected($filters['status'] === 'read')>Read</option>
                </select>
            </label>
            <label class="field">
                <span>Severity</span>
                <select name="severity">
                    <option value="">Semua severity</option>
                    @foreach(['info', 'success', 'warning', 'critical'] as $severity)
                        <option value="{{ $severity }}" @selected($filters['severity'] === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>Category</span>
                <select name="category">
                    <option value="">Semua category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>Tanggal mulai</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}">
            </label>
            <label class="field">
                <span>Tanggal akhir</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}">
            </label>
            <label class="field">
                <span>Tampil</span>
                <select name="per_page">
                    @foreach([20, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?: 20) === $size)>{{ $size }} notification</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if(array_filter($filters))
                    <a class="btn secondary" href="{{ route('central.notifications.index') }}">Reset</a>
                @endif
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $notifications->total() }} notification ditemukan</span>
            <span>Halaman {{ $notifications->currentPage() }} dari {{ $notifications->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Notification</th><th>Tenant</th><th>Category</th><th>Status</th><th>Waktu</th><th class="action-col wide">Aksi</th></tr></thead>
                <tbody>
                @forelse($notifications as $notification)
                    <tr>
                        <td>
                            <strong>{{ $notification->title }}</strong>
                            <div class="muted">{{ $notification->message }}</div>
                        </td>
                        <td>{{ $notification->tenant?->name ?? '-' }}<div class="muted">{{ $notification->tenant?->slug }}</div></td>
                        <td>
                            <span class="badge {{ $notification->severityBadgeClass() }}">{{ $notification->severity }}</span>
                            <div class="muted">{{ $notification->category }}</div>
                        </td>
                        <td><span class="badge {{ $notification->status === 'unread' ? 'pending' : 'ready' }}">{{ $notification->status }}</span></td>
                        <td>{{ $notification->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td>
                            <div class="actions">
                                @if($notification->action_url)
                                    <a class="btn secondary" href="{{ $notification->action_url }}">{{ $notification->action_label ?? 'Buka' }}</a>
                                @endif
                                @if($notification->status === 'unread')
                                    <form method="post" action="{{ route('central.notifications.read', $notification) }}" data-submit-once>
                                        @csrf
                                        @method('put')
                                        <button class="dms-btn dms-btn-outline dms-btn-sm" type="submit" title="Tandai read" aria-label="Tandai notification read" data-loading-text="..."><i class="bi bi-check2"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-bell"></i><strong>{{ array_filter($filters) ? 'Notification tidak ditemukan' : 'Belum ada notification' }}</strong><span>{{ array_filter($filters) ? 'Ubah filter untuk melihat notification lain.' : 'Event penting SaaS akan muncul di sini setelah ada trigger.' }}</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $notifications->links() }}</div>
    </div>
</x-central.layouts.app>
