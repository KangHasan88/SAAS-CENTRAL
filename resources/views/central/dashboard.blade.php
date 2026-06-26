<x-central.layouts.app title="Dashboard">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-building"></i></div><span class="badge">Tenant</span></div>
            <div class="stat-value">{{ $tenantCount }}</div>
            <div class="stat-label">Total tenant terdaftar</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-check-circle"></i></div><span class="badge active">Aktif</span></div>
            <div class="stat-value">{{ $activeTenantCount }}</div>
            <div class="stat-label">Tenant aktif</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-hourglass-split"></i></div><span class="badge pending">Pending</span></div>
            <div class="stat-value">{{ $pendingTenantCount }}</div>
            <div class="stat-label">Tenant menunggu setup</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-activity"></i></div><span class="badge pending">Audit</span></div>
            <div class="stat-value">{{ $tenantAuditCount }}</div>
            <div class="stat-label">Aktivitas tenant 24 jam</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-hdd-network"></i></div><span class="badge {{ $remoteModuleIssueCount > 0 ? 'missing' : 'ready' }}">Remote</span></div>
            <div class="stat-value">{{ $remoteModuleCount }}</div>
            <div class="stat-label">{{ $remotePendingProvisionCount }} pending callback, {{ $remoteModuleIssueCount }} health issue</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div><span class="badge {{ $failedProvisionCount > 0 ? 'missing' : 'ready' }}">Operasional</span></div>
            <div class="stat-value">{{ $actionRequiredCount }}</div>
            <div class="stat-label">Butuh tindakan, {{ $failedProvisionCount }} provisioning gagal</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><span class="badge active">Cash In</span></div>
            <div class="stat-value metric-value">{{ money_idr($monthlyPaymentAmount) }}</div>
            <div class="stat-label">Pembayaran confirmed bulan ini</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-clipboard-data"></i></div><span class="badge {{ $openInvoiceAmount > 0 ? 'pending' : 'ready' }}">AR</span></div>
            <div class="stat-value metric-value">{{ money_idr($openInvoiceAmount) }}</div>
            <div class="stat-label">{{ $partialInvoiceCount }} partial, {{ $overdueInvoiceCount }} overdue</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-journal-check"></i></div><span class="badge active">GL</span></div>
            <div class="stat-value">{{ $postedJournalCount }}</div>
            <div class="stat-label">Journal posted</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-bell"></i></div><span class="badge {{ $criticalNotificationCount > 0 ? 'missing' : ($unreadNotificationCount > 0 ? 'pending' : 'ready') }}">Notif</span></div>
            <div class="stat-value">{{ $unreadNotificationCount }}</div>
            <div class="stat-label">{{ $criticalNotificationCount }} critical belum dibaca</div>
        </div>
    </div>
    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2 class="section-title">Operational command center</h2>
                <p class="section-subtitle">Prioritas harian Central sebelum operator masuk ke detail tenant, modul, billing, atau notification.</p>
            </div>
            <span class="badge {{ ($tenantNeedsActivationCount + $moduleResourceIssueCount + $failedProvisionCount + $remoteModuleIssueCount + $overdueInvoiceCount) > 0 ? 'pending' : 'ready' }}">
                {{ ($tenantNeedsActivationCount + $moduleResourceIssueCount + $failedProvisionCount + $remoteModuleIssueCount + $overdueInvoiceCount) > 0 ? 'Perlu review' : 'Stabil' }}
            </span>
        </div>
        <div class="stats-grid">
            <a class="card stat-card" href="{{ route('central.tenants.index') }}">
                <div class="stat-header"><div class="stat-icon"><i class="bi bi-building-exclamation"></i></div><span class="badge {{ $tenantNeedsActivationCount > 0 ? 'pending' : 'ready' }}">Tenant</span></div>
                <div class="stat-value">{{ $tenantNeedsActivationCount }}</div>
                <div class="stat-label">Tenant belum aktif atau suspended</div>
            </a>
            <a class="card stat-card" href="{{ route('central.tenants.index') }}">
                <div class="stat-header"><div class="stat-icon"><i class="bi bi-database-exclamation"></i></div><span class="badge {{ $moduleResourceIssueCount > 0 ? 'missing' : 'ready' }}">Resource</span></div>
                <div class="stat-value">{{ $moduleResourceIssueCount }}</div>
                <div class="stat-label">Modul tanpa DB/storage siap</div>
            </a>
            <a class="card stat-card" href="{{ route('central.modules.index') }}">
                <div class="stat-header"><div class="stat-icon"><i class="bi bi-cloud-arrow-up"></i></div><span class="badge {{ $remotePendingProvisionCount > 0 ? 'pending' : 'ready' }}">Callback</span></div>
                <div class="stat-value">{{ $remotePendingProvisionCount }}</div>
                <div class="stat-label">Remote provisioning pending</div>
            </a>
            <a class="card stat-card" href="{{ route('central.tenants.index') }}">
                <div class="stat-header"><div class="stat-icon"><i class="bi bi-x-octagon"></i></div><span class="badge {{ $failedProvisionCount > 0 ? 'missing' : 'ready' }}">Failed</span></div>
                <div class="stat-value">{{ $failedProvisionCount }}</div>
                <div class="stat-label">Provisioning gagal perlu retry</div>
            </a>
            <a class="card stat-card" href="{{ route('central.modules.index') }}">
                <div class="stat-header"><div class="stat-icon"><i class="bi bi-heart-pulse"></i></div><span class="badge {{ $remoteModuleIssueCount > 0 ? 'missing' : 'ready' }}">Health</span></div>
                <div class="stat-value">{{ $remoteModuleIssueCount }}</div>
                <div class="stat-label">Remote module degraded/down</div>
            </a>
            <a class="card stat-card" href="{{ route('central.billing.index', ['invoice_status' => 'overdue']) }}">
                <div class="stat-header"><div class="stat-icon"><i class="bi bi-receipt-cutoff"></i></div><span class="badge {{ $overdueInvoiceCount > 0 ? 'missing' : 'ready' }}">AR</span></div>
                <div class="stat-value">{{ $overdueInvoiceCount }}</div>
                <div class="stat-label">Invoice overdue perlu follow-up</div>
            </a>
        </div>
        @if($expiredModuleCount > 0)
            <div class="form-note spaced">
                <i class="bi bi-info-circle"></i>
                Ada {{ $expiredModuleCount }} modul aktif yang sudah melewati expiry. Review entitlement tenant sebelum invoice/akses berikutnya.
            </div>
        @endif
    </div>
    <div class="card section-gap">
        <div class="stat-header">
            <div>
                <h2>Notification Center</h2>
                <div class="muted">Issue operasional terbaru yang belum dibaca.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.notifications.index') }}"><i class="bi bi-bell"></i> Semua notification</a>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Severity</th><th>Kategori</th><th>Notifikasi</th><th>Tenant</th><th class="action-col">Aksi</th></tr></thead><tbody>
            @forelse($recentNotifications as $notification)
                <tr>
                    <td><span class="badge {{ $notification->severityBadgeClass() }}">{{ $notification->severity }}</span></td>
                    <td>{{ $notification->category }}</td>
                    <td><strong>{{ $notification->title }}</strong><div class="muted">{{ $notification->message }}</div></td>
                    <td>{{ $notification->tenant?->name ?? '-' }}</td>
                    <td>
                        @if($notification->action_url)
                            <a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ $notification->action_url }}" title="{{ $notification->action_label ?? 'Buka detail' }}" aria-label="{{ $notification->action_label ?? 'Buka detail' }}"><i class="bi bi-box-arrow-up-right"></i></a>
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                </tr>
            @empty<tr><td colspan="5"><div class="empty-state"><i class="bi bi-check-circle"></i><strong>Tidak ada notification unread</strong><span>Issue baru dari billing, provisioning, dan remote health akan muncul di sini.</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
    <div class="card section-gap">
        <div class="stat-header">
            <div>
                <h2>Invoice membutuhkan follow-up</h2>
                <div class="muted">Invoice issued, partial, dan overdue yang masih memiliki outstanding.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.billing.index') }}"><i class="bi bi-receipt"></i> Billing Central</a>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Invoice</th><th>Tenant</th><th>Status</th><th>Due</th><th>Total</th><th>Outstanding</th><th class="action-col">Aksi</th></tr></thead><tbody>
            @forelse($recentOpenInvoices as $invoice)
                <tr>
                    <td><strong>{{ $invoice->number }}</strong></td>
                    <td>{{ $invoice->tenant->name }}</td>
                    <td><span class="badge {{ $invoice->status === 'overdue' ? 'missing' : ($invoice->status === 'partial' ? 'ready' : 'pending') }}">{{ $invoice->status }}</span></td>
                    <td>{{ $invoice->due_on?->format('d M Y') ?? '-' }}</td>
                    <td>{{ money_idr($invoice->total_cents) }}</td>
                    <td>{{ money_idr($invoice->balanceCents()) }}</td>
                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.billing.invoices.show', $invoice) }}" title="Detail invoice" aria-label="Detail invoice {{ $invoice->number }}"><i class="bi bi-receipt-cutoff"></i></a></td>
                </tr>
            @empty<tr><td colspan="7"><div class="empty-state"><i class="bi bi-check-circle"></i><strong>Tidak ada invoice terbuka</strong><span>Invoice yang perlu follow-up akan muncul di sini.</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
    <div class="card section-gap">
        <div class="stat-header">
            <div>
                <h2>Tenant-module membutuhkan tindakan</h2>
                <div class="muted">Prioritas provisioning gagal, resource belum siap, dan entitlement expired.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.tenants.index') }}"><i class="bi bi-building-gear"></i> Kelola tenant</a>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Tenant</th><th>Modul</th><th>Database</th><th>Storage</th><th>Provisioning</th><th class="action-col">Aksi</th></tr></thead><tbody>
            @forelse($actionRequiredAssignments as $assignment)
                @php($latestOperation = $assignment->provisioningOperations->first())
                <tr>
                    <td><strong>{{ $assignment->tenant->name }}</strong><div class="muted">{{ $assignment->tenant->slug }}</div></td>
                    <td><strong>{{ $assignment->module->name }}</strong><div class="muted">{{ $assignment->module->key }}</div>@if($assignment->expires_at?->isPast())<span class="badge missing">Expired</span>@endif</td>
                    <td><span class="badge {{ $assignment->databaseConnection?->provisioned_at ? 'ready' : 'missing' }}">{{ $assignment->databaseConnection?->provisioned_at ? 'Siap' : 'Belum siap' }}</span></td>
                    <td><span class="badge {{ $assignment->storage?->isReady() ? 'ready' : 'missing' }}">{{ $assignment->storage?->isReady() ? 'Siap' : 'Belum siap' }}</span></td>
                    <td><span class="badge {{ $latestOperation?->status === 'failed' ? 'missing' : 'pending' }}">{{ $latestOperation?->status ?? 'Belum ada' }}</span>@if($latestOperation?->message)<div class="muted">{{ $latestOperation->message }}</div>@endif</td>
                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.show', $assignment->tenant) }}" title="Kelola tenant-module" aria-label="Kelola {{ $assignment->tenant->name }} {{ $assignment->module->name }}"><i class="bi bi-sliders"></i></a></td>
                </tr>
            @empty<tr><td colspan="6"><div class="empty-state"><i class="bi bi-check-circle"></i><strong>Tidak ada tindakan tertunda</strong><span>Semua tenant-module memiliki resource dan status provisioning yang siap.</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
    <div class="card section-gap">
        <div class="stat-header">
            <div>
                <h2>Remote module monitor</h2>
                <div class="muted">Ringkasan modul yang berjalan di service/VPS sendiri.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.modules.index') }}"><i class="bi bi-grid"></i> Module registry</a>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Modul</th><th>Endpoint</th><th>Health</th><th>Checked</th></tr></thead><tbody>
            @forelse($remoteModules as $module)
                <tr>
                    <td><strong>{{ $module->name }}</strong><div class="muted">{{ $module->key }}</div></td>
                    <td>{{ $module->remote_base_url }}</td>
                    <td><span class="badge {{ $module->remoteHealthBadgeClass() }}">{{ $module->remoteHealthLabel() }}</span>@if($module->remote_health_message)<div class="muted">{{ $module->remote_health_message }}</div>@endif</td>
                    <td>{{ $module->remote_health_checked_at?->format('d M Y H:i') ?? 'Belum ada' }}</td>
                </tr>
            @empty<tr><td colspan="4"><div class="empty-state"><i class="bi bi-hdd-network"></i><strong>Belum ada remote module</strong><span>Modul remote akan muncul setelah deployment mode remote didaftarkan.</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
    <div class="card section-gap">
        <div class="stat-header">
            <div>
                <h2>Aktivitas terbaru</h2>
                <div class="muted">Jejak audit terakhir dari Central dan tenant.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.audit-logs.index') }}"><i class="bi bi-shield-check"></i> Semua audit</a>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Waktu</th><th>Scope</th><th>Event</th><th>Tenant</th><th>Actor</th></tr></thead><tbody>
            @forelse($recentAuditLogs as $log)
                <tr>
                    <td>{{ $log->created_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
                    <td><span class="badge {{ $log->scopeBadgeClass() }}">{{ $log->scopeLabel() }}</span></td>
                    <td><strong>{{ $log->event }}</strong></td>
                    <td>{{ $log->tenant?->name ?? '-' }}</td>
                    <td>{{ $log->actorLabel() }}</td>
                </tr>
            @empty<tr><td colspan="5"><div class="empty-state"><i class="bi bi-shield-check"></i><strong>Belum ada aktivitas</strong><span>Aktivitas Central dan tenant akan muncul di sini.</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
    <div class="card section-gap">
        <div class="stat-header">
            <div>
                <h2>Tenant terbaru</h2>
                <div class="muted">Ringkasan tenant yang baru dibuat beserta domain dan modul awalnya.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.tenants.index') }}"><i class="bi bi-building"></i> Semua tenant</a>
        </div>
        <div class="dms-table-wrap">
            <table class="table"><thead><tr><th>Tenant</th><th>Domain utama</th><th>Status</th><th>Modul</th><th class="action-col">Aksi</th></tr></thead><tbody>
            @forelse($recentTenants as $tenant)
                <tr>
                    <td><strong>{{ $tenant->name }}</strong><div class="muted">{{ $tenant->slug }}</div></td>
                    <td>{{ $tenant->domains->first()?->host ?? 'Belum ada domain' }}</td>
                    <td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td>
                    <td>{{ $tenant->module_assignments_count }} modul</td>
                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.show', $tenant) }}" title="Detail" aria-label="Kelola {{ $tenant->name }}"><i class="bi bi-sliders"></i></a></td>
                </tr>
            @empty<tr><td colspan="5"><div class="empty-state"><i class="bi bi-building"></i><strong>Belum ada tenant</strong><span>Tenant yang baru dibuat akan muncul di sini.</span></div></td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
</x-central.layouts.app>
