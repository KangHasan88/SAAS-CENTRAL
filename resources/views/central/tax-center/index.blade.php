<x-central.layouts.app title="Tax Center">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-receipt"></i></div><span class="badge">Invoice</span></div>
            <div class="stat-value">{{ $invoiceCount }}</div>
            <div class="stat-label">Invoice non-void pada periode filter</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-cash-stack"></i></div><span class="badge active">DPP</span></div>
            <div class="stat-value metric-value">{{ money_idr($taxableBase) }}</div>
            <div class="stat-label">Kena pajak standar + customer non-PKP</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-percent"></i></div><span class="badge pending">PPN</span></div>
            <div class="stat-value metric-value">{{ money_idr($ppnAmount) }}</div>
            <div class="stat-label">Pajak keluaran dari invoice</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-file-earmark-check"></i></div><span class="badge">PPh 23</span></div>
            <div class="stat-value metric-value">{{ money_idr($pph23Amount) }}</div>
            <div class="stat-label">Bukti potong customer tercatat</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Filter Tax Center</h2>
                <div class="muted">Pusat rekap PPN, customer non-PKP/non-pajak, dan PPh 23 berdasarkan invoice serta payment.</div>
            </div>
            <div class="toolbar">
                <span class="badge">Periode {{ $dateFrom->format('d M Y') }} - {{ $dateTo->format('d M Y') }}</span>
                <a class="btn secondary" href="{{ route('central.tax-center.export', array_filter([
                    'date_from' => $filters['date_from'] ?? '',
                    'date_to' => $filters['date_to'] ?? '',
                    'tenant_id' => $filters['tenant_id'] ?? '',
                    'invoice_status' => $filters['invoice_status'] ?? '',
                    'tax_treatment' => $filters['tax_treatment'] ?? '',
                ])) }}"><i class="bi bi-download"></i> Export CSV</a>
            </div>
        </div>
        <form method="get" action="{{ route('central.tax-center.index') }}" class="filter-grid section-gap-sm">
            <label class="field">Dari tanggal
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? $dateFrom->toDateString() }}">
            </label>
            <label class="field">Sampai tanggal
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? $dateTo->toDateString() }}">
            </label>
            <label class="field">Tenant
                <select name="tenant_id">
                    <option value="">Semua tenant</option>
                    @foreach($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected(($filters['tenant_id'] ?? '') === $tenant->id)>{{ $tenant->name }} / {{ $tenant->slug }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Status invoice
                <select name="invoice_status">
                    <option value="">Semua non-void</option>
                    @foreach(['draft', 'issued', 'partial', 'paid', 'overdue'] as $status)
                        <option value="{{ $status }}" @selected(($filters['invoice_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Perlakuan pajak
                <select name="tax_treatment">
                    <option value="">Semua perlakuan</option>
                    <option value="standard" @selected(($filters['tax_treatment'] ?? '') === 'standard')>Kena pajak standar</option>
                    <option value="non_pkp" @selected(($filters['tax_treatment'] ?? '') === 'non_pkp')>Customer non-PKP</option>
                    <option value="non_taxable" @selected(($filters['tax_treatment'] ?? '') === 'non_taxable')>Tidak kena pajak</option>
                    <option value="exempt" @selected(($filters['tax_treatment'] ?? '') === 'exempt')>Dibebaskan pajak</option>
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.tax-center.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Rekap perlakuan pajak</h2>
                <div class="muted">Ringkasan DPP, PPN, dan total invoice per kategori pajak tenant.</div>
            </div>
            <span class="badge pending">PPN / Non-PKP</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Perlakuan pajak</th><th>Label</th><th>Invoice</th><th>DPP / Subtotal</th><th>PPN</th><th>Total invoice</th></tr></thead>
                <tbody>
                @forelse($taxTreatmentRows as $row)
                    <tr>
                        <td><strong>{{ $row['tax_treatment_label'] }}</strong><div class="muted">{{ $row['tax_treatment'] }}</div></td>
                        <td>{{ $row['tax_label'] }}</td>
                        <td>{{ $row['invoice_count'] }}</td>
                        <td>{{ money_idr($row['subtotal_cents']) }}</td>
                        <td>{{ money_idr($row['tax_cents']) }}</td>
                        <td>{{ money_idr($row['total_cents']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i><strong>Belum ada data pajak</strong><span>Invoice pada periode filter akan muncul di sini.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Invoice pajak</h2>
                <div class="muted">Daftar invoice yang menjadi dasar rekap PPN dan perlakuan pajak.</div>
            </div>
            <span class="badge">Max 50 data</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Invoice</th><th>Tenant</th><th>Status</th><th>Issue</th><th>Perlakuan</th><th>DPP</th><th>PPN</th><th>Total</th></tr></thead>
                <tbody>
                @forelse($invoiceRows as $invoice)
                    <tr>
                        <td><a href="{{ route('central.billing.invoices.show', $invoice) }}"><strong>{{ $invoice->number }}</strong></a></td>
                        <td>{{ $invoice->tenant?->name }}<div class="muted">{{ $invoice->tenant?->slug }}</div></td>
                        <td><span class="badge {{ in_array($invoice->status, ['paid', 'issued'], true) ? 'active' : 'pending' }}">{{ $invoice->status }}</span></td>
                        <td>{{ $invoice->issued_on?->format('d M Y') ?? '-' }}</td>
                        <td>{{ data_get($invoice->metadata, 'customer.tax_treatment', 'standard') }}</td>
                        <td>{{ money_idr($invoice->subtotal_cents) }}</td>
                        <td>{{ money_idr($invoice->tax_cents) }}</td>
                        <td><strong>{{ money_idr($invoice->total_cents) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-receipt-cutoff"></i><strong>Belum ada invoice</strong><span>Ubah filter atau buat invoice terlebih dahulu.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>PPh 23 / Bukti potong</h2>
                <div class="muted">Potongan PPh 23 dicatat saat payment. Ini bukan PPN invoice, tapi kredit pajak dari customer.</div>
            </div>
            <span class="badge">Max 50 data</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Payment</th><th>Invoice</th><th>Tenant</th><th>Diterima</th><th>Cash</th><th>PPh 23</th><th>Bukti potong</th></tr></thead>
                <tbody>
                @forelse($pph23Rows as $payment)
                    <tr>
                        <td><strong>{{ $payment->reference }}</strong></td>
                        <td>
                            @if($payment->invoice)
                                <a href="{{ route('central.billing.invoices.show', $payment->invoice) }}">{{ $payment->invoice->number }}</a>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>{{ $payment->tenant?->name }}<div class="muted">{{ $payment->tenant?->slug }}</div></td>
                        <td>{{ $payment->received_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td>{{ money_idr($payment->amount_cents) }}</td>
                        <td><strong>{{ money_idr($payment->withholdingTaxCents()) }}</strong></td>
                        <td>{{ data_get($payment->metadata, 'withholding_tax_slip') ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-file-earmark-check"></i><strong>Belum ada PPh 23</strong><span>Isi potongan PPh 23 saat mencatat payment jika customer memotong pajak.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-central.layouts.app>
