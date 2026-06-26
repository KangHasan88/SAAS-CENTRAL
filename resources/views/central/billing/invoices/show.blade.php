<x-central.layouts.app title="Invoice {{ $invoice->number }}">
    @php
        $statusClass = match ($invoice->status) {
            'paid', 'issued' => 'active',
            'overdue' => 'missing',
            'void' => 'suspended',
            default => 'pending',
        };
        $canIssue = $invoice->status === 'draft';
        $canVoid = in_array($invoice->status, ['draft', 'issued', 'overdue'], true) && $invoice->paid_cents <= 0 && $invoice->payments->isEmpty();
        $canRecordPayment = $invoice->balanceCents() > 0 && in_array($invoice->status, ['issued', 'partial', 'overdue'], true);
        $legal = $invoice->metadata['legal_entity'] ?? config('billing.legal_entity', []);
        $tax = $invoice->metadata['tax'] ?? [
            'enabled' => false,
            'label' => config('billing.tax.label', 'PPN'),
            'rate' => config('billing.tax.rate', 0),
            'amount_cents' => $invoice->tax_cents,
        ];
        $customer = $invoice->metadata['customer'] ?? [
            'type' => $invoice->tenant->customer_type ?? 'company',
            'tax_treatment' => $invoice->tenant->tax_treatment ?? 'standard',
            'tax_identifier' => $invoice->tenant->tax_identifier,
            'billing_address' => $invoice->tenant->billing_address,
        ];
        $taxTreatmentLabels = [
            'standard' => 'Kena pajak standar',
            'non_pkp' => 'Customer non-PKP',
            'non_taxable' => 'Tidak kena pajak',
            'exempt' => 'Dibebaskan pajak',
        ];
        $customerTypeLabel = ($customer['type'] ?? 'company') === 'individual' ? 'Perorangan' : 'Perusahaan';
        $taxTreatmentLabel = $taxTreatmentLabels[$customer['tax_treatment'] ?? 'standard'] ?? 'Kena pajak standar';
        $withholdingTaxTotal = $invoice->payments->sum(fn ($payment) => $payment->withholdingTaxCents());
    @endphp

    <div class="grid">
        <div class="card metric">
            <span class="muted">Invoice</span>
            <strong class="metric-value">{{ $invoice->number }}</strong>
            <span class="badge {{ $statusClass }}">{{ $invoice->status }}</span>
        </div>
        <div class="card metric">
            <span class="muted">Tenant</span>
            <strong class="metric-value">{{ $invoice->tenant->name }}</strong>
            <span class="muted">{{ $invoice->tenant->slug }}</span>
        </div>
        <div class="card metric">
            <span class="muted">Issue / Due</span>
            <strong class="metric-value">{{ $invoice->issued_on?->format('d M Y') ?? '-' }}</strong>
            <span class="muted">Jatuh tempo {{ $invoice->due_on?->format('d M Y') ?? '-' }}</span>
        </div>
        <div class="card metric">
            <span class="muted">Outstanding</span>
            <strong class="metric-value">{{ money_idr($invoice->balanceCents()) }}</strong>
            <span class="muted">Paid {{ money_idr($invoice->paid_cents) }}</span>
        </div>
    </div>

    <div class="invoice-layout">
        <div>
            <div class="card">
                <div class="section-header">
                    <div>
                        <h2>Rincian invoice</h2>
                        <div class="muted">Breakdown consolidated untuk base plan, commissioning modul, dan monthly modul.</div>
                    </div>
                    <div class="toolbar">
                        <a class="dms-btn dms-btn-outline" href="{{ route('central.billing.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a>
                        @if($canIssue)
                            <form method="post" action="{{ route('central.billing.invoices.issue', $invoice) }}" data-submit-once>
                                @csrf
                                @method('put')
                                <button class="dms-btn" type="submit" data-loading-text="Menerbitkan..."><i class="bi bi-send-check"></i> Terbitkan invoice</button>
                            </form>
                        @endif
                        @if($canVoid)
                            <form method="post" action="{{ route('central.billing.invoices.void', $invoice) }}" data-submit-once onsubmit="return confirm('Batalkan invoice {{ $invoice->number }}?')">
                                @csrf
                                @method('put')
                                <button class="btn danger" type="submit" data-loading-text="Membatalkan..."><i class="bi bi-x-circle"></i> Void</button>
                            </form>
                        @endif
                        <a class="dms-btn" href="{{ route('central.billing.invoices.pdf', $invoice) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> Buka PDF</a>
                    </div>
                </div>

                <div class="invoice-status-strip">
                    <div>
                        <strong>{{ $invoice->subscription?->plan?->name ?? 'Tanpa plan' }}</strong>
                        <span>Invoice {{ $invoice->currency }} untuk periode subscription tenant.</span>
                    </div>
                    <span class="badge {{ $statusClass }}">{{ $invoice->status }}</span>
                </div>

                <div class="invoice-panel-grid">
                    <div class="invoice-info-panel">
                        <span class="label">Ditagihkan kepada</span>
                        <strong>{{ $invoice->tenant->name }}</strong>
                        <span>Tenant ID: {{ $invoice->tenant->slug }}</span>
                        <span>{{ $customerTypeLabel }} | {{ $taxTreatmentLabel }}</span>
                        <span>Tax ID: {{ $customer['tax_identifier'] ?: '-' }}</span>
                        <span>Alamat billing: {{ $customer['billing_address'] ?: '-' }}</span>
                    </div>
                    <div class="invoice-info-panel">
                        <span class="label">Penerbit</span>
                        <strong>{{ $legal['name'] ?? 'Badan hukum belum diset' }}</strong>
                        <span>NPWP: {{ $legal['tax_id'] ?? '-' }}</span>
                        <span>{{ $legal['address'] ?? 'Alamat penerbit belum diatur' }}</span>
                        <span>{{ $tax['label'] ?? 'Tax' }} {{ ($tax['enabled'] ?? false) ? ((float) ($tax['rate'] ?? 0) * 100).'%' : 'nonaktif' }}</span>
                    </div>
                </div>

                <div class="tax-snapshot-grid">
                    <div class="tax-snapshot-card">
                        <span>Perlakuan pajak</span>
                        <strong>{{ $taxTreatmentLabel }}</strong>
                    </div>
                    <div class="tax-snapshot-card">
                        <span>Customer</span>
                        <strong>{{ $customerTypeLabel }}</strong>
                    </div>
                    <div class="tax-snapshot-card">
                        <span>Tax ID</span>
                        <strong>{{ $customer['tax_identifier'] ?: '-' }}</strong>
                    </div>
                    <div class="tax-snapshot-card">
                        <span>{{ $tax['label'] ?? 'Tax' }}</span>
                        <strong>{{ ($tax['enabled'] ?? false) ? ((float) ($tax['rate'] ?? 0) * 100).'%' : 'Nonaktif' }} / {{ money_idr($invoice->tax_cents) }}</strong>
                    </div>
                </div>

                <div class="dms-table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Komponen</th><th>Modul</th><th>Qty</th><th>Unit</th><th>Amount</th><th>Meta</th></tr>
                        </thead>
                        <tbody>
                        @forelse($invoice->items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->description }}</strong>
                                    @if(data_get($item->metadata, 'component'))
                                        <div class="muted">{{ str_replace('_', ' ', data_get($item->metadata, 'component')) }}</div>
                                    @endif
                                </td>
                                <td>{{ $item->module?->name ?? '-' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ money_idr($item->unit_amount_cents) }}</td>
                                <td><strong>{{ money_idr($item->amount_cents) }}</strong></td>
                                <td>
                                    @if(data_get($item->metadata, 'pricing_mode'))
                                        <span class="badge pending">{{ data_get($item->metadata, 'pricing_mode') }}</span>
                                    @else
                                        <span class="muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i><strong>Belum ada item invoice</strong><span>Invoice ini belum memiliki line item.</span></div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card section-gap">
                <div class="section-header">
                    <div>
                        <h2>Status pembayaran</h2>
                        <div class="muted">Catatan pembayaran yang sudah masuk terhadap invoice ini.</div>
                    </div>
                </div>
                <div class="dms-table-wrap">
                    <table class="table">
                        <thead><tr><th>Referensi</th><th>Status</th><th>Metode</th><th>Diterima</th><th>Cash diterima</th><th>PPh 23</th><th>Settlement</th></tr></thead>
                        <tbody>
                        @forelse($invoice->payments as $payment)
                            <tr>
                                <td><strong>{{ $payment->reference }}</strong></td>
                                <td><span class="badge {{ $payment->status === 'confirmed' ? 'active' : 'pending' }}">{{ $payment->status }}</span></td>
                                <td>{{ $payment->method ?? '-' }}</td>
                                <td>{{ $payment->received_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td>{{ money_idr($payment->amount_cents) }}</td>
                                <td>
                                    {{ money_idr($payment->withholdingTaxCents()) }}
                                    @if(data_get($payment->metadata, 'withholding_tax_slip'))
                                        <div class="muted">Bupot: {{ data_get($payment->metadata, 'withholding_tax_slip') }}</div>
                                    @endif
                                </td>
                                <td><strong>{{ money_idr($payment->settlementCents()) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="empty-state"><i class="bi bi-wallet2"></i><strong>Belum ada pembayaran</strong><span>Outstanding masih {{ money_idr($invoice->balanceCents()) }}.</span></div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <aside class="invoice-summary-card">
            <div class="invoice-summary-head">
                <strong>Ringkasan invoice</strong>
                <span>{{ $invoice->number }} | {{ $invoice->tenant->name }}</span>
            </div>
            <div class="invoice-summary-body">
                <div class="invoice-summary-row"><span>Subtotal</span><strong>{{ money_idr($invoice->subtotal_cents) }}</strong></div>
                <div class="invoice-summary-row"><span>Discount</span><strong>{{ money_idr($invoice->discount_cents) }}</strong></div>
                <div class="invoice-summary-row"><span>{{ $tax['label'] ?? 'Tax' }}</span><strong>{{ money_idr($invoice->tax_cents) }}</strong></div>
                <div class="invoice-summary-row total"><span>Total</span><strong>{{ $invoice->formattedTotal() }}</strong></div>
                <div class="invoice-summary-row"><span>Paid / settled</span><strong>{{ money_idr($invoice->paid_cents) }}</strong></div>
                <div class="invoice-summary-row"><span>PPh 23 dipotong</span><strong>{{ money_idr($withholdingTaxTotal) }}</strong></div>
                <div class="invoice-summary-row outstanding"><span>Outstanding</span><strong>{{ money_idr($invoice->balanceCents()) }}</strong></div>
                @if($canRecordPayment)
                    <form method="post" action="{{ route('central.billing.invoices.payments.store', $invoice) }}" class="form-grid" data-submit-once>
                        @csrf
                        <div class="form-note full">
                            <i class="bi bi-info-circle"></i>
                            <span>Catat pembayaran yang sudah masuk. Status invoice otomatis berubah menjadi partial atau paid.</span>
                        </div>
                        <label class="field full">Nominal diterima
                            <input type="text" name="amount" value="{{ old('amount') }}" placeholder="contoh: 450.000" data-currency-input required>
                        </label>
                        <label class="field full">Potongan PPh 23
                            <input type="text" name="withholding_tax" value="{{ old('withholding_tax') }}" placeholder="Opsional, contoh: 9.000" data-currency-input>
                            <span>Isi jika customer memotong PPh 23 dan memberi bukti potong. Nilai ini menutup outstanding, tapi bukan cash masuk.</span>
                        </label>
                        <label class="field full">Nomor bukti potong
                            <input type="text" name="withholding_tax_slip" value="{{ old('withholding_tax_slip') }}" placeholder="Opsional">
                        </label>
                        <label class="field full">Metode
                            <select name="method" required>
                                <option value="bank_transfer" @selected(old('method', 'bank_transfer') === 'bank_transfer')>Bank transfer</option>
                                <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                                <option value="manual_adjustment" @selected(old('method') === 'manual_adjustment')>Manual adjustment</option>
                                <option value="other" @selected(old('method') === 'other')>Lainnya</option>
                            </select>
                        </label>
                        <label class="field full">Referensi pembayaran
                            <input type="text" name="reference" value="{{ old('reference') }}" placeholder="Opsional, misalnya nomor mutasi bank">
                        </label>
                        <label class="field full">Tanggal diterima
                            <input type="datetime-local" name="received_at" value="{{ old('received_at') }}">
                        </label>
                        <div class="form-actions">
                            <button class="dms-btn" type="submit" data-loading-text="Menyimpan..."><i class="bi bi-wallet2"></i> Catat pembayaran</button>
                        </div>
                    </form>
                @elseif($invoice->status === 'draft')
                    <div class="info-callout">
                        <i class="bi bi-info-circle"></i>
                        <strong>Masih draft</strong>
                        <span>Terbitkan invoice terlebih dahulu sebelum mencatat pembayaran.</span>
                    </div>
                @elseif($invoice->status === 'void')
                    <div class="info-callout">
                        <i class="bi bi-x-circle"></i>
                        <strong>Invoice void</strong>
                        <span>Invoice yang dibatalkan tidak bisa menerima pembayaran.</span>
                    </div>
                @else
                    <div class="info-callout">
                        <i class="bi bi-check-circle"></i>
                        <strong>Lunas</strong>
                        <span>Invoice ini sudah tidak memiliki outstanding.</span>
                    </div>
                @endif
            </div>
        </aside>
    </div>
</x-central.layouts.app>
