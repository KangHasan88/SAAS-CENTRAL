<x-central.layouts.app title="Reporting Central">
    <div class="card">
        <div class="section-header">
            <div>
                <h2>Filter reporting</h2>
                <div class="muted">Batasi periode collection dan revenue agar report tetap ringan saat data makin besar.</div>
            </div>
            <div class="toolbar">
                <span class="badge">Periode: {{ $dateFrom->format('d M Y') }} - {{ $dateTo->format('d M Y') }}</span>
                <a class="btn secondary" href="{{ route('central.reporting.export', array_filter([
                    'date_from' => $filters['date_from'] ?? '',
                    'date_to' => $filters['date_to'] ?? '',
                    'payment_status' => $filters['payment_status'] ?? '',
                    'payment_method' => $filters['payment_method'] ?? '',
                ])) }}"><i class="bi bi-download"></i> Export CSV</a>
            </div>
        </div>
        <form method="get" action="{{ route('central.reporting.index') }}" class="filter-grid section-gap-sm">
            <label class="field">
                <span>Dari tanggal</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? $dateFrom->toDateString() }}">
            </label>
            <label class="field">
                <span>Sampai tanggal</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? $dateTo->toDateString() }}">
            </label>
            <label class="field">
                <span>Status payment</span>
                <select name="payment_status">
                    <option value="">Semua status</option>
                    @foreach(['pending', 'confirmed', 'failed'] as $status)
                        <option value="{{ $status }}" @selected(($filters['payment_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>Metode payment</span>
                <select name="payment_method">
                    <option value="">Semua metode</option>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>{{ str_replace('_', ' ', $method) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="btn" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
                @if(($filters['date_from'] ?? null) || ($filters['date_to'] ?? null) || ($filters['payment_status'] ?? null) || ($filters['payment_method'] ?? null))
                    <a class="btn secondary" href="{{ route('central.reporting.index') }}">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-building"></i></div><span class="badge">Tenant</span></div>
            <div class="stat-value">{{ $tenantCount }}</div>
            <div class="stat-label">{{ $activeTenantCount }} tenant aktif</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-grid-3x3-gap"></i></div><span class="badge">Module</span></div>
            <div class="stat-value">{{ $enabledModuleCount }}</div>
            <div class="stat-label">Entitlement aktif dari {{ $moduleCount }} modul tersedia</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div><span class="badge active">MRR</span></div>
            <div class="stat-value metric-value">{{ money_idr($monthlyRevenue) }}</div>
            <div class="stat-label">Revenue confirmed pada periode filter</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-clipboard-data"></i></div><span class="badge pending">AR</span></div>
            <div class="stat-value metric-value">{{ money_idr($openReceivable) }}</div>
            <div class="stat-label">{{ $partialInvoiceCount }} partial, {{ $paidInvoiceCount }} paid</div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-journal-check"></i></div><span class="badge active">GL</span></div>
            <div class="stat-value">{{ $postedJournalCount }}</div>
            <div class="stat-label">Journal posted ke Accounting</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-exclamation-diamond"></i></div><span class="badge {{ $unbalancedJournalCount > 0 ? 'missing' : 'ready' }}">{{ $unbalancedJournalCount > 0 ? 'Butuh cek' : 'Ready' }}</span></div>
            <div class="stat-value">{{ $unbalancedJournalCount }}</div>
            <div class="stat-label">Journal tidak balance</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-receipt-cutoff"></i></div><span class="badge ready">Paid</span></div>
            <div class="stat-value">{{ $paidInvoiceCount }}</div>
            <div class="stat-label">Invoice lunas</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-hourglass-split"></i></div><span class="badge pending">Partial</span></div>
            <div class="stat-value">{{ $partialInvoiceCount }}</div>
            <div class="stat-label">Invoice dibayar sebagian</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-calendar2-week"></i></div><span class="badge">Period</span></div>
            <div class="stat-value metric-value">{{ $dateFrom->format('d M') }} - {{ $dateTo->format('d M') }}</div>
            <div class="stat-label">Periode reporting aktif</div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-receipt"></i></div><span class="badge">Invoice pajak</span></div>
            <div class="stat-value">{{ $taxInvoiceCount }}</div>
            <div class="stat-label">Invoice non-void pada periode terbit</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-cash-stack"></i></div><span class="badge active">DPP kena pajak</span></div>
            <div class="stat-value metric-value">{{ money_idr($taxableBase) }}</div>
            <div class="stat-label">Kena pajak standar + customer non-PKP</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-percent"></i></div><span class="badge pending">Pajak</span></div>
            <div class="stat-value metric-value">{{ money_idr($taxAmount) }}</div>
            <div class="stat-label">Akumulasi PPN/pajak invoice</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-file-earmark-check"></i></div><span class="badge">PPh 23</span></div>
            <div class="stat-value metric-value">{{ money_idr($withholdingTaxAmount) }}</div>
            <div class="stat-label">Bukti potong yang dicatat dari payment</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-slash-circle"></i></div><span class="badge">Non-pajak</span></div>
            <div class="stat-value metric-value">{{ money_idr($nonTaxableBase) }}</div>
            <div class="stat-label">Tidak kena pajak + dibebaskan pajak</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Tenant status</h2>
                <div class="muted">Distribusi lifecycle tenant untuk laporan operasional Central.</div>
            </div>
            <span class="badge pending">Operational Report</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Status</th><th>Total tenant</th></tr></thead>
                <tbody>
                @forelse($tenantStatusRows as $row)
                    <tr>
                        <td><span class="badge {{ $row->status }}">{{ $row->status }}</span></td>
                        <td>{{ $row->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2"><div class="empty-state"><i class="bi bi-building"></i><strong>Belum ada tenant</strong><span>Report tenant akan muncul setelah registry terisi.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Rekap pajak invoice</h2>
                <div class="muted">Ringkasan pajak dan non-pajak berdasarkan tanggal terbit invoice. Draft/issued/paid dihitung selama invoice tidak void.</div>
            </div>
            <span class="badge pending">Tax Report</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Perlakuan pajak</th><th>Label pajak</th><th>Invoice</th><th>DPP / Subtotal</th><th>Pajak</th><th>Total invoice</th></tr></thead>
                <tbody>
                @forelse($taxRows as $row)
                    <tr>
                        <td><strong>{{ $row['tax_treatment_label'] }}</strong><div class="muted">{{ $row['tax_treatment'] }}</div></td>
                        <td>{{ $row['tax_label'] }}</td>
                        <td>{{ $row['invoice_count'] }}</td>
                        <td>{{ money_idr($row['subtotal_cents']) }}</td>
                        <td>{{ money_idr($row['tax_cents']) }}</td>
                        <td>{{ money_idr($row['total_cents']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i><strong>Belum ada invoice pajak</strong><span>Invoice non-void pada periode filter akan direkap di sini.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Module adoption</h2>
                <div class="muted">Top 15 modul berdasarkan jumlah tenant aktif.</div>
            </div>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Modul</th><th>Deployment</th><th>Status platform</th><th>Tenant aktif</th></tr></thead>
                <tbody>
                @forelse($moduleRows as $module)
                    <tr>
                        <td><strong>{{ $module->name }}</strong><div class="muted">{{ $module->key }}</div></td>
                        <td><span class="badge {{ $module->isRemote() ? 'pending' : 'ready' }}">{{ $module->isRemote() ? 'Remote' : 'Embedded' }}</span></td>
                        <td><span class="badge {{ $module->is_available ? 'active' : 'suspended' }}">{{ $module->is_available ? 'Tersedia' : 'Nonaktif' }}</span></td>
                        <td>{{ $module->enabled_tenant_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty-state"><i class="bi bi-grid"></i><strong>Belum ada modul</strong><span>Adoption report mengikuti registry modul Central.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Collection report</h2>
                <div class="muted">Ringkasan pembayaran tenant berdasarkan metode, status, dan periode filter.</div>
            </div>
            <span class="badge active">Cash In</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Metode</th><th>Status</th><th>Total transaksi</th><th>Cash diterima</th><th>PPh 23</th></tr></thead>
                <tbody>
                @forelse($paymentRows as $row)
                    <tr>
                        <td><strong>{{ str_replace('_', ' ', $row->method) }}</strong></td>
                        <td><span class="badge {{ $row->status === 'confirmed' ? 'active' : 'pending' }}">{{ $row->status }}</span></td>
                        <td>{{ $row->total }}</td>
                        <td>{{ money_idr((int) $row->amount_cents) }}</td>
                        <td>{{ money_idr((int) $row->withholding_tax_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="bi bi-cash-stack"></i><strong>Belum ada collection</strong><span>Payment confirmed/pending akan muncul di sini.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>Invoice aging</h2>
                <div class="muted">Bucket umur piutang untuk invoice issued, partial, dan overdue.</div>
            </div>
            <span class="badge pending">AR Aging</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Bucket</th><th>Invoice terbuka</th><th>Outstanding</th></tr></thead>
                <tbody>
                @foreach($invoiceAgingRows as $bucket => $row)
                    <tr>
                        <td><strong>{{ $bucket }}</strong></td>
                        <td>{{ $row['count'] }}</td>
                        <td>{{ money_idr($row['amount_cents']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-central.layouts.app>
