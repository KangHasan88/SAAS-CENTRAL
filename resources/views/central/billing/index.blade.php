<x-central.layouts.app title="Billing Central">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-box-seam"></i></div><span class="badge">Base plan</span></div>
            <div class="stat-value">{{ $activePlanCount }}</div>
            <div class="stat-label">Paket dasar platform aktif</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-arrow-repeat"></i></div><span class="badge active">Subscription</span></div>
            <div class="stat-value">{{ $activeSubscriptionCount }}</div>
            <div class="stat-label">Subscription aktif/trial</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-receipt"></i></div><span class="badge pending">Invoice</span></div>
            <div class="stat-value">{{ $openInvoiceCount }}</div>
            <div class="stat-label">Invoice draft/issued/overdue</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-wallet2"></i></div><span class="badge">AR</span></div>
            <div class="stat-value metric-value">{{ money_idr($openInvoiceAmount) }}</div>
            <div class="stat-label">Nilai invoice terbuka</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Base platform plan</h2>
                <div class="muted">Dua jalur komersial platform: UMKM dan Enterprise. Harga ini belum termasuk commissioning dan monthly per modul.</div>
            </div>
            <span class="badge pending">Base Fee</span>
        </div>
        <div class="info-callout section-gap-sm">
            <i class="bi bi-info-circle"></i>
            <strong>Relasi billing:</strong>
            <span>invoice tenant digabung dari base plan platform, commissioning modul, dan monthly modul. Harga modul tetap diatur dari registry modul atau override tenant-module.</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Kode</th><th>Nama</th><th>Skema</th><th>Siklus</th><th>Base fee</th><th>Status</th><th>Subscription</th></tr></thead>
                <tbody>
                @forelse($plans as $plan)
                    <tr>
                        <td><strong>{{ $plan->code }}</strong></td>
                        <td>{{ $plan->name }}</td>
                        <td>
                            @if($plan->code === 'umkm')
                                <strong>Assisted / sesuai kemampuan</strong>
                                <div class="muted">Commissioning dan monthly per modul fleksibel: default, nego, free, atau override tenant.</div>
                            @else
                                <strong>Kontrak enterprise</strong>
                                <div class="muted">Base fee dan modul bisa mengikuti kontrak/SLA, termasuk remote module atau VPS terpisah.</div>
                            @endif
                        </td>
                        <td>{{ $plan->billing_cycle }}</td>
                        <td>{{ $plan->formattedPrice() }}</td>
                        <td><span class="badge {{ $plan->is_active ? 'active' : 'suspended' }}">{{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $plan->subscriptions_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-box-seam"></i><strong>Belum ada base platform plan</strong><span>Plan akan menjadi sumber subscription tenant untuk biaya dasar platform.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Subscription tenant</h2>
                <div class="muted">Kontrak tenant terhadap base plan platform. Harga modul ditarik dari tenant-module pricing saat invoice dibuat.</div>
            </div>
            <div class="sync-panel {{ $missingSubscriptionCount > 0 ? 'warning' : 'ready' }}">
                @if($missingSubscriptionCount > 0)
                    <div>
                        <strong>{{ $missingSubscriptionCount }} tenant perlu sync</strong>
                        <span>Tenant aktif belum punya base subscription.</span>
                    </div>
                    <form method="post" action="{{ route('central.billing.subscriptions.sync') }}" data-submit-once>
                        @csrf
                        <button class="dms-btn dms-btn-sm" type="submit" data-loading-text="Sync...">
                            <i class="bi bi-arrow-repeat"></i> Sync subscription
                        </button>
                    </form>
                @else
                    <i class="bi bi-check-circle"></i>
                    <div>
                        <strong>Tersinkron</strong>
                        <span>Semua tenant aktif sudah punya subscription.</span>
                    </div>
                @endif
            </div>
        </div>
        <form method="get" action="{{ route('central.billing.index') }}" class="filter-grid billing-filter billing-filter-subscription section-gap-sm">
            <input type="hidden" name="invoice_q" value="{{ $filters['invoice_q'] ?? '' }}">
            <input type="hidden" name="invoice_status" value="{{ $filters['invoice_status'] ?? '' }}">
            <input type="hidden" name="invoices_per_page" value="{{ $filters['invoices_per_page'] ?? 10 }}">
            <label class="field">Cari tenant
                <input type="text" name="subscription_q" value="{{ $filters['subscription_q'] ?? '' }}" placeholder="Nama atau slug tenant">
            </label>
            <label class="field">Status subscription
                <select name="subscription_status">
                    <option value="">Semua status</option>
                    @foreach(['active', 'trialing', 'past_due', 'canceled'] as $status)
                        <option value="{{ $status }}" @selected(($filters['subscription_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Plan
                <select name="plan_id">
                    <option value="">Semua plan</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->getKey() }}" @selected((string) ($filters['plan_id'] ?? '') === (string) $plan->getKey())>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Tampil
                <select name="subscriptions_per_page">
                    @foreach([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['subscriptions_per_page'] ?? 10) === $size)>{{ $size }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.billing.index') }}">Reset</a>
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $subscriptionTotal }} subscription ditemukan</span>
            <span>Halaman {{ $subscriptions->currentPage() }} dari {{ $subscriptions->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Tenant</th><th>Plan</th><th>Pricing</th><th>Status</th><th>Periode</th><th>Trial selesai</th><th class="action-col wide">Aksi</th></tr></thead>
                <tbody>
                @forelse($subscriptions as $subscription)
                    <tr>
                        <td><strong>{{ $subscription->tenant->name }}</strong><div class="muted">{{ $subscription->tenant->slug }}</div></td>
                        <td>{{ $subscription->plan?->name ?? 'Tanpa plan' }}</td>
                        <td><span class="badge {{ $subscription->pricing_mode === 'flat' ? 'active' : 'pending' }}">{{ $subscription->pricingLabel() }}</span><div class="muted">{{ money_idr($subscription->basePriceCents()) }}</div></td>
                        <td><span class="badge {{ in_array($subscription->status, ['active', 'trialing'], true) ? 'active' : 'pending' }}">{{ $subscription->status }}</span></td>
                        <td>{{ $subscription->current_period_starts_on?->format('d M Y') ?? '-' }} - {{ $subscription->current_period_ends_on?->format('d M Y') ?? '-' }}</td>
                        <td>{{ $subscription->trial_ends_on?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <form method="post" action="{{ route('central.billing.subscriptions.invoices.store', $subscription) }}" data-submit-once>
                                @csrf
                                <button class="dms-btn dms-btn-outline" type="submit" title="Buat draft invoice" aria-label="Buat draft invoice {{ $subscription->tenant->name }}" data-loading-text="Membuat..."><i class="bi bi-receipt-cutoff"></i> Draft invoice</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-arrow-repeat"></i><strong>Belum ada subscription</strong><span>Tenant aktif akan otomatis diikat ke base plan UMKM atau Enterprise.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $subscriptions->links() }}</div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Invoice terbaru</h2>
                <div class="muted">Invoice consolidated untuk base plan, commissioning modul, dan monthly modul tenant. Gunakan filter saat invoice mulai banyak.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.billing.invoices.export', array_filter([
                'invoice_q' => $filters['invoice_q'] ?? '',
                'invoice_status' => $filters['invoice_status'] ?? '',
            ])) }}"><i class="bi bi-download"></i> Export CSV</a>
        </div>
        <form method="get" action="{{ route('central.billing.index') }}" class="filter-grid billing-filter billing-filter-invoice section-gap-sm">
            <input type="hidden" name="subscription_q" value="{{ $filters['subscription_q'] ?? '' }}">
            <input type="hidden" name="subscription_status" value="{{ $filters['subscription_status'] ?? '' }}">
            <input type="hidden" name="plan_id" value="{{ $filters['plan_id'] ?? '' }}">
            <input type="hidden" name="subscriptions_per_page" value="{{ $filters['subscriptions_per_page'] ?? 10 }}">
            <label class="field">Cari invoice / tenant
                <input type="text" name="invoice_q" value="{{ $filters['invoice_q'] ?? '' }}" placeholder="Nomor invoice, tenant, atau slug">
            </label>
            <label class="field">Status invoice
                <select name="invoice_status">
                    <option value="">Semua status</option>
                    @foreach(['draft', 'issued', 'partial', 'paid', 'overdue', 'void'] as $status)
                        <option value="{{ $status }}" @selected(($filters['invoice_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Tampil
                <select name="invoices_per_page">
                    @foreach([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['invoices_per_page'] ?? 10) === $size)>{{ $size }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.billing.index') }}">Reset</a>
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $invoiceTotal }} invoice ditemukan</span>
            <span>Halaman {{ $invoices->currentPage() }} dari {{ $invoices->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Nomor</th><th>Tenant</th><th>Status</th><th>Issue</th><th>Due</th><th>Total</th><th>Outstanding</th><th class="action-col">Aksi</th></tr></thead>
                <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td><strong><a href="{{ route('central.billing.invoices.show', $invoice) }}">{{ $invoice->number }}</a></strong></td>
                        <td>{{ $invoice->tenant->name }}</td>
                        <td><span class="badge {{ $invoice->status === 'paid' ? 'active' : ($invoice->status === 'overdue' ? 'missing' : 'pending') }}">{{ $invoice->status }}</span></td>
                        <td>{{ $invoice->issued_on?->format('d M Y') ?? '-' }}</td>
                        <td>{{ $invoice->due_on?->format('d M Y') ?? '-' }}</td>
                        <td>{{ $invoice->formattedTotal() }}</td>
                        <td>{{ money_idr($invoice->balanceCents()) }}</td>
                        <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.billing.invoices.show', $invoice) }}" title="Detail invoice" aria-label="Detail invoice {{ $invoice->number }}"><i class="bi bi-box-arrow-up-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-receipt"></i><strong>Belum ada invoice</strong><span>Invoice akan dibuat setelah rule billing disepakati.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $invoices->links() }}</div>
    </div>
</x-central.layouts.app>
