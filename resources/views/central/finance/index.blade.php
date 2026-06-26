<x-central.layouts.app title="Finance Central">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><span class="badge active">Cash In</span></div>
            <div class="stat-value metric-value">{{ money_idr($paidAmount) }}</div>
            <div class="stat-label">Pembayaran confirmed</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-hourglass"></i></div><span class="badge pending">Pending</span></div>
            <div class="stat-value metric-value">{{ money_idr($pendingAmount) }}</div>
            <div class="stat-label">Pembayaran menunggu validasi</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-file-earmark-check"></i></div><span class="badge">PPh 23</span></div>
            <div class="stat-value metric-value">{{ money_idr($withholdingTaxAmount) }}</div>
            <div class="stat-label">Bukti potong confirmed</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-clipboard-data"></i></div><span class="badge">AR</span></div>
            <div class="stat-value metric-value">{{ money_idr($receivableAmount) }}</div>
            <div class="stat-label">Piutang invoice terbuka</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-exclamation-circle"></i></div><span class="badge {{ $overdueInvoiceCount > 0 ? 'missing' : 'ready' }}">Overdue</span></div>
            <div class="stat-value">{{ $overdueInvoiceCount }}</div>
            <div class="stat-label">Invoice melewati jatuh tempo</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Payment monitor</h2>
                <div class="muted">Kas masuk SaaS dari tenant. Gunakan filter saat volume payment mulai besar.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.finance.payments.export', array_filter([
                'payment_q' => $filters['payment_q'] ?? '',
                'payment_status' => $filters['payment_status'] ?? '',
                'payment_method' => $filters['payment_method'] ?? '',
            ])) }}"><i class="bi bi-download"></i> Export CSV</a>
        </div>
        <form method="get" action="{{ route('central.finance.index') }}" class="filter-grid finance-filter finance-filter-payment section-gap-sm">
            <input type="hidden" name="receivable_q" value="{{ $filters['receivable_q'] ?? '' }}">
            <input type="hidden" name="receivable_status" value="{{ $filters['receivable_status'] ?? '' }}">
            <input type="hidden" name="receivables_per_page" value="{{ $filters['receivables_per_page'] ?? 10 }}">
            <label class="field">Cari payment
                <input type="text" name="payment_q" value="{{ $filters['payment_q'] ?? '' }}" placeholder="Referensi, invoice, tenant">
            </label>
            <label class="field">Status
                <select name="payment_status">
                    <option value="">Semua status</option>
                    @foreach(['pending', 'confirmed', 'failed', 'void'] as $status)
                        <option value="{{ $status }}" @selected(($filters['payment_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Metode
                <select name="payment_method">
                    <option value="">Semua metode</option>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>{{ str_replace('_', ' ', $method) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Tampil
                <select name="payments_per_page">
                    @foreach([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['payments_per_page'] ?? 10) === $size)>{{ $size }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.finance.index') }}">Reset</a>
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $paymentTotal }} payment ditemukan</span>
            <span>Halaman {{ $payments->currentPage() }} dari {{ $payments->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Referensi</th><th>Tenant</th><th>Invoice</th><th>Status</th><th>Metode</th><th>Diterima</th><th>Cash</th><th>PPh 23</th><th>Settlement</th></tr></thead>
                <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td><strong>{{ $payment->reference }}</strong></td>
                        <td>{{ $payment->tenant->name }}</td>
                        <td>
                            @if($payment->invoice)
                                <a href="{{ route('central.billing.invoices.show', $payment->invoice) }}"><strong>{{ $payment->invoice->number }}</strong></a>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $payment->status === 'confirmed' ? 'active' : 'pending' }}">{{ $payment->status }}</span></td>
                        <td>{{ $payment->method ?? '-' }}</td>
                        <td>{{ $payment->received_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td>{{ money_idr($payment->amount_cents) }}</td>
                        <td>{{ money_idr($payment->withholdingTaxCents()) }}</td>
                        <td><strong>{{ money_idr($payment->settlementCents()) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-state"><i class="bi bi-cash-stack"></i><strong>Belum ada payment</strong><span>Payment tenant akan masuk ke monitor finance.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $payments->links() }}</div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Account receivable</h2>
                <div class="muted">Invoice issued/overdue yang masih memiliki outstanding balance.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.finance.receivables.export', array_filter([
                'receivable_q' => $filters['receivable_q'] ?? '',
                'receivable_status' => $filters['receivable_status'] ?? '',
            ])) }}"><i class="bi bi-download"></i> Export CSV</a>
        </div>
        <form method="get" action="{{ route('central.finance.index') }}" class="filter-grid finance-filter finance-filter-receivable section-gap-sm">
            <input type="hidden" name="payment_q" value="{{ $filters['payment_q'] ?? '' }}">
            <input type="hidden" name="payment_status" value="{{ $filters['payment_status'] ?? '' }}">
            <input type="hidden" name="payment_method" value="{{ $filters['payment_method'] ?? '' }}">
            <input type="hidden" name="payments_per_page" value="{{ $filters['payments_per_page'] ?? 10 }}">
            <label class="field">Cari invoice / tenant
                <input type="text" name="receivable_q" value="{{ $filters['receivable_q'] ?? '' }}" placeholder="Nomor invoice, tenant, slug">
            </label>
            <label class="field">Status AR
                <select name="receivable_status">
                    <option value="">Semua status</option>
                    @foreach(['issued', 'partial', 'overdue'] as $status)
                        <option value="{{ $status }}" @selected(($filters['receivable_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Tampil
                <select name="receivables_per_page">
                    @foreach([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['receivables_per_page'] ?? 10) === $size)>{{ $size }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.finance.index') }}">Reset</a>
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $receivableTotal }} piutang ditemukan</span>
            <span>Halaman {{ $receivables->currentPage() }} dari {{ $receivables->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Invoice</th><th>Tenant</th><th>Status</th><th>Due</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Progress</th></tr></thead>
                <tbody>
                @forelse($receivables as $invoice)
                    @php($paidPercent = $invoice->total_cents > 0 ? min(100, round(($invoice->paid_cents / $invoice->total_cents) * 100)) : 0)
                    <tr>
                        <td><a href="{{ route('central.billing.invoices.show', $invoice) }}"><strong>{{ $invoice->number }}</strong></a></td>
                        <td>{{ $invoice->tenant->name }}</td>
                        <td><span class="badge {{ $invoice->status === 'overdue' ? 'missing' : ($invoice->status === 'partial' ? 'ready' : 'pending') }}">{{ $invoice->status }}</span></td>
                        <td>{{ $invoice->due_on?->format('d M Y') ?? '-' }}</td>
                        <td>{{ money_idr($invoice->total_cents) }}</td>
                        <td>{{ money_idr($invoice->paid_cents) }}</td>
                        <td>{{ money_idr($invoice->balanceCents()) }}</td>
                        <td><span class="badge {{ $paidPercent > 0 ? 'ready' : 'pending' }}">{{ $paidPercent }}%</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-clipboard-check"></i><strong>Tidak ada piutang terbuka</strong><span>Invoice issued/partial/overdue akan muncul di sini.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $receivables->links() }}</div>
    </div>
</x-central.layouts.app>
