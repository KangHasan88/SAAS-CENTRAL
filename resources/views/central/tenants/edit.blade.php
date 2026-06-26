<x-central.layouts.app title="Edit Tenant">
    <x-slot:topAction><div class="actions"><a class="btn secondary" href="{{ route('central.tenants.show', $tenant) }}"><i class="bi bi-arrow-left"></i> Kembali</a></div></x-slot:topAction>
    <form class="card form-card form-grid" method="post" action="{{ route('central.tenants.update', $tenant) }}" data-submit-once data-tenant-billing-form>
        @csrf
        @method('put')
        <div class="form-intro">
            <h2>Edit registry tenant</h2>
            <div class="muted">Perbarui identitas, domain utama, dan zona waktu tenant.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Informasi tenant</span>
                <p>Slug dipakai sebagai identitas internal. Perubahan domain wajib diverifikasi ulang.</p>
            </div>
            <label class="field">Nama tenant<input name="name" value="{{ old('name', $tenant->name) }}" maxlength="255" required></label>
            <label class="field">Slug<input name="slug" value="{{ old('slug', $tenant->slug) }}" maxlength="80" pattern="[A-Za-z0-9_-]+" required></label>
            <label class="field span-8">Domain tenant<input type="text" name="host" value="{{ old('host', $primaryDomain?->host) }}" placeholder="tenant.example.com" maxlength="253" required></label>
            <label class="field span-4">Zona waktu<select name="timezone" required><option value="Asia/Jakarta" @selected(old('timezone', $tenant->timezone) === 'Asia/Jakarta')>Asia/Jakarta</option><option value="Asia/Makassar" @selected(old('timezone', $tenant->timezone) === 'Asia/Makassar')>Asia/Makassar</option><option value="Asia/Jayapura" @selected(old('timezone', $tenant->timezone) === 'Asia/Jayapura')>Asia/Jayapura</option></select></label>
            <label class="field span-4">
                Segment
                <select name="segment" required data-billing-segment>
                    <option value="enterprise" @selected(old('segment', $tenant->segment ?? 'enterprise') === 'enterprise')>Enterprise</option>
                    <option value="umkm" @selected(old('segment', $tenant->segment) === 'umkm')>UMKM</option>
                </select>
            </label>
            <label class="field span-8">
                Billing profile
                <select name="billing_profile" required data-billing-profile>
                    <option value="enterprise_standard" @selected(old('billing_profile', $tenant->billing_profile ?? 'enterprise_standard') === 'enterprise_standard')>Enterprise standard / negotiated</option>
                    <option value="assisted_digitalization" @selected(old('billing_profile', $tenant->billing_profile) === 'assisted_digitalization')>UMKM assisted digitalization</option>
                </select>
                <small class="muted">Segment dan billing profile otomatis sinkron agar laporan tenant tidak bias.</small>
            </label>
            <div class="form-note"><i class="bi bi-shield-check"></i> Mengganti domain utama akan mengubah statusnya menjadi belum terverifikasi. Status aktif tenant tidak diubah otomatis.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Profil pajak</span>
                <p>Status pajak tenant dipakai sebagai snapshot invoice. Non-PKP customer tetap bisa kena PPN jika badan hukum platform sudah PKP.</p>
            </div>
            <label class="field span-4">
                Tipe customer
                <select name="customer_type" required>
                    <option value="company" @selected(old('customer_type', $tenant->customer_type ?? 'company') === 'company')>Perusahaan / badan usaha</option>
                    <option value="individual" @selected(old('customer_type', $tenant->customer_type) === 'individual')>Perorangan</option>
                </select>
            </label>
            <label class="field span-4">
                Perlakuan pajak
                <select name="tax_treatment" required>
                    <option value="standard" @selected(old('tax_treatment', $tenant->tax_treatment ?? 'standard') === 'standard')>Kena pajak standar</option>
                    <option value="non_pkp" @selected(old('tax_treatment', $tenant->tax_treatment) === 'non_pkp')>Customer non-PKP</option>
                    <option value="non_taxable" @selected(old('tax_treatment', $tenant->tax_treatment) === 'non_taxable')>Tidak kena pajak</option>
                    <option value="exempt" @selected(old('tax_treatment', $tenant->tax_treatment) === 'exempt')>Dibebaskan pajak</option>
                </select>
            </label>
            <label class="field span-4">NPWP/NIK/Tax ID<input name="tax_identifier" value="{{ old('tax_identifier', $tenant->tax_identifier) }}" maxlength="80" placeholder="Opsional"></label>
            <label class="field full">Alamat billing<textarea name="billing_address" rows="3" placeholder="Alamat legal/billing untuk invoice">{{ old('billing_address', $tenant->billing_address) }}</textarea></label>
            <div class="form-note full"><i class="bi bi-receipt"></i> Customer non-PKP dicatat untuk status customer, bukan otomatis bebas PPN. Yang membuat pajak 0 adalah Tidak kena pajak atau Dibebaskan pajak.</div>
        </div>
        <div class="form-actions"><button class="btn" type="submit" data-loading-text="Menyimpan..."><i class="bi bi-check-circle"></i> Simpan perubahan</button><a class="btn secondary" href="{{ route('central.tenants.show', $tenant) }}">Batal</a></div>
    </form>
    <script>
        document.querySelectorAll('[data-tenant-billing-form]').forEach(function (form) {
            const segmentInput = form.querySelector('[data-billing-segment]');
            const profileInput = form.querySelector('[data-billing-profile]');
            if (! segmentInput || ! profileInput) return;

            const expectedProfile = function (segment) {
                return segment === 'umkm' ? 'assisted_digitalization' : 'enterprise_standard';
            };
            const expectedSegment = function (profile) {
                return profile === 'assisted_digitalization' ? 'umkm' : 'enterprise';
            };

            profileInput.addEventListener('change', function () {
                segmentInput.value = expectedSegment(profileInput.value);
            });

            segmentInput.addEventListener('change', function () {
                profileInput.value = expectedProfile(segmentInput.value);
            });
        });
    </script>
</x-central.layouts.app>
