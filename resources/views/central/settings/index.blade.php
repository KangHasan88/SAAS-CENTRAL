<x-central.layouts.app title="Settings Central">
    @php
        $legal = $settings['legal_entity'];
        $tax = $settings['tax'];
        $invoice = $settings['invoice'];
        $bank = $settings['bank_account'];
        $platform = $settings['platform'];
    @endphp

    <div class="grid">
        <div class="card metric">
            <span class="muted">Legal entity</span>
            <strong class="metric-value">{{ $legal['name'] }}</strong>
            <span class="muted">NPWP {{ $legal['tax_id'] }}</span>
        </div>
        <div class="card metric">
            <span class="muted">Pajak invoice</span>
            <strong class="metric-value">{{ $tax['label'] }} {{ ((float) $tax['rate']) * 100 }}%</strong>
            <span class="badge {{ $tax['enabled'] ? 'active' : 'pending' }}">{{ $tax['enabled'] ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <div class="card metric">
            <span class="muted">Invoice</span>
            <strong class="metric-value">{{ $invoice['prefix'] }}</strong>
            <span class="muted">Jatuh tempo {{ $invoice['due_days'] }} hari</span>
        </div>
        <div class="card metric">
            <span class="muted">Platform domain</span>
            <strong class="metric-value">{{ $platform['base_domain'] }}</strong>
            <span class="muted">{{ $platform['tenant_domain_pattern'] }}</span>
        </div>
    </div>

    <form method="post" action="{{ route('central.settings.update') }}" class="card form-grid form-card" data-submit-once>
        @csrf
        @method('put')

        <div class="form-intro">
            <h2>Settings Central</h2>
            <div class="muted">Konfigurasi legal entity, pajak, invoice, rekening, dan domain platform. Nilai ini dipakai sebagai snapshot saat invoice baru dibuat.</div>
        </div>

        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Legal entity</span>
                <p>Identitas badan hukum penerbit invoice SaaS.</p>
            </div>
            <label class="field">Nama badan hukum
                <input type="text" name="legal_entity[name]" value="{{ old('legal_entity.name', $legal['name']) }}" required>
            </label>
            <label class="field">NPWP
                <input type="text" name="legal_entity[tax_id]" value="{{ old('legal_entity.tax_id', $legal['tax_id']) }}" placeholder="Opsional">
            </label>
            <label class="field full">Alamat badan hukum
                <textarea name="legal_entity[address]" rows="3" placeholder="Alamat sesuai identitas badan hukum">{{ old('legal_entity.address', $legal['address']) }}</textarea>
            </label>
        </div>

        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Perpajakan</span>
                <p>PPN dipakai untuk invoice jika platform sudah PKP. PPh 23 tetap dicatat di payment sebagai bukti potong customer.</p>
            </div>
            <label class="choice-card field full">
                <input type="hidden" name="tax[enabled]" value="0">
                <input type="checkbox" name="tax[enabled]" value="1" @checked(old('tax.enabled', $tax['enabled']))>
                <span class="choice-box"><i class="bi bi-check-lg"></i></span>
                <span><strong>Aktifkan PPN invoice</strong><small>Jika aktif, invoice baru memakai rate pajak di bawah untuk tenant kena pajak dan customer non-PKP.</small></span>
            </label>
            <label class="field">Label pajak
                <input type="text" name="tax[label]" value="{{ old('tax.label', $tax['label']) }}" required>
            </label>
            <label class="field">Rate pajak (%)
                <input type="number" step="0.01" min="0" max="100" name="tax[rate_percent]" value="{{ old('tax.rate_percent', ((float) $tax['rate']) * 100) }}" required>
                <span>Contoh PPN 11% isi 11.</span>
            </label>
        </div>

        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Invoice</span>
                <p>Nomor invoice dan jatuh tempo default untuk draft invoice baru.</p>
            </div>
            <label class="field">Prefix invoice
                <input type="text" name="invoice[prefix]" value="{{ old('invoice.prefix', $invoice['prefix']) }}" required>
                <span>Gunakan huruf besar/angka/strip/underscore. Contoh: INV.</span>
            </label>
            <label class="field">Jatuh tempo default
                <input type="number" min="0" max="365" name="invoice[due_days]" value="{{ old('invoice.due_days', $invoice['due_days']) }}" required>
                <span>Jumlah hari dari tanggal invoice diterbitkan.</span>
            </label>
            <label class="field full">Catatan invoice
                <textarea name="invoice[notes]" rows="3" placeholder="Catatan default di invoice">{{ old('invoice.notes', $invoice['notes']) }}</textarea>
            </label>
        </div>

        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Rekening pembayaran</span>
                <p>Informasi rekening resmi untuk ditampilkan di invoice/komunikasi billing.</p>
            </div>
            <label class="field">Bank
                <input type="text" name="bank_account[bank_name]" value="{{ old('bank_account.bank_name', $bank['bank_name']) }}" placeholder="Contoh: BCA">
            </label>
            <label class="field">Nomor rekening
                <input type="text" name="bank_account[account_number]" value="{{ old('bank_account.account_number', $bank['account_number']) }}">
            </label>
            <label class="field full">Nama pemilik rekening
                <input type="text" name="bank_account[account_name]" value="{{ old('bank_account.account_name', $bank['account_name']) }}">
            </label>
        </div>

        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Platform domain</span>
                <p>Dipakai untuk mapping tenant default dan persiapan go-live domain.</p>
            </div>
            <label class="field">Base domain
                <input type="text" name="platform[base_domain]" value="{{ old('platform.base_domain', $platform['base_domain']) }}" required>
            </label>
            <label class="field">Tenant domain pattern
                <input type="text" name="platform[tenant_domain_pattern]" value="{{ old('platform.tenant_domain_pattern', $platform['tenant_domain_pattern']) }}" required>
                <span>Gunakan placeholder {tenant}. Contoh: {tenant}.saas.kurmigo.id.</span>
            </label>
        </div>

        <div class="form-actions">
            <button class="dms-btn" type="submit" data-loading-text="Menyimpan..."><i class="bi bi-save"></i> Simpan settings</button>
        </div>
    </form>
</x-central.layouts.app>
