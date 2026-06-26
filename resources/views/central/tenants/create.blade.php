<x-central.layouts.app title="Tambah Tenant">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.tenants.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a></x-slot:topAction>
    <form class="card form-card form-grid" method="post" action="{{ route('central.tenants.store') }}" data-submit-once data-tenant-domain-form>
        @csrf
        <div class="form-intro">
            <h2>Registry tenant</h2>
            <div class="muted">Data dasar tenant, domain utama, zona waktu, dan modul awal yang akan disiapkan.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Informasi tenant</span>
                <p>Identitas utama tenant yang dipakai central registry, domain, dan default lokal waktu.</p>
            </div>
            <label class="field">Nama tenant<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="field">Slug<input name="slug" value="{{ old('slug') }}" maxlength="80" pattern="[A-Za-z0-9_-]+" required data-tenant-slug></label>
            <label class="field span-8">
                Domain tenant
                <input type="text" name="host" value="{{ old('host') }}" placeholder="{{ $baseDomain ? 'Otomatis: {slug}.'.$baseDomain : 'tenant.example.com' }}" maxlength="253" @required(! $baseDomain) data-tenant-host>
                <small class="muted">
                    @if($baseDomain)
                        Kosongkan untuk otomatis memakai <span data-default-domain-preview>{slug}.{{ $baseDomain }}</span>. Isi hanya jika memakai custom domain.
                    @else
                        Wajib diisi sampai SAAS_BASE_DOMAIN dikonfigurasi.
                    @endif
                </small>
            </label>
            <label class="field span-4">Zona waktu<select name="timezone" required><option value="Asia/Jakarta" @selected(old('timezone', 'Asia/Jakarta') === 'Asia/Jakarta')>Asia/Jakarta</option><option value="Asia/Makassar" @selected(old('timezone') === 'Asia/Makassar')>Asia/Makassar</option><option value="Asia/Jayapura" @selected(old('timezone') === 'Asia/Jayapura')>Asia/Jayapura</option></select></label>
            <label class="field span-4">
                Segment
                <select name="segment" required data-billing-segment>
                    <option value="enterprise" @selected(old('segment', 'enterprise') === 'enterprise')>Enterprise</option>
                    <option value="umkm" @selected(old('segment') === 'umkm')>UMKM</option>
                </select>
            </label>
            <label class="field span-8">
                Billing profile
                <select name="billing_profile" required data-billing-profile>
                    <option value="enterprise_standard" @selected(old('billing_profile', 'enterprise_standard') === 'enterprise_standard')>Enterprise standard / negotiated</option>
                    <option value="assisted_digitalization" @selected(old('billing_profile') === 'assisted_digitalization')>UMKM assisted digitalization</option>
                </select>
                <small class="muted">Segment dan billing profile otomatis sinkron agar laporan tenant tidak bias.</small>
            </label>
            @if($baseDomain)
                <div class="form-note"><i class="bi bi-globe2"></i> Default tenant domain mengikuti wildcard DNS: <strong>*.{{ $baseDomain }}</strong>. Setelah DNS aktif, tenant bisa login dari domain default ini.</div>
            @endif
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Profil pajak</span>
                <p>Tentukan status pajak tenant sejak awal. Non-PKP customer tetap bisa kena PPN jika badan hukum platform sudah PKP.</p>
            </div>
            <label class="field span-4">
                Tipe customer
                <select name="customer_type" required>
                    <option value="company" @selected(old('customer_type', 'company') === 'company')>Perusahaan / badan usaha</option>
                    <option value="individual" @selected(old('customer_type') === 'individual')>Perorangan</option>
                </select>
            </label>
            <label class="field span-4">
                Perlakuan pajak
                <select name="tax_treatment" required>
                    <option value="standard" @selected(old('tax_treatment', 'standard') === 'standard')>Kena pajak standar</option>
                    <option value="non_pkp" @selected(old('tax_treatment') === 'non_pkp')>Customer non-PKP</option>
                    <option value="non_taxable" @selected(old('tax_treatment') === 'non_taxable')>Tidak kena pajak</option>
                    <option value="exempt" @selected(old('tax_treatment') === 'exempt')>Dibebaskan pajak</option>
                </select>
            </label>
            <label class="field span-4">NPWP/NIK/Tax ID<input name="tax_identifier" value="{{ old('tax_identifier') }}" maxlength="80" placeholder="Opsional"></label>
            <label class="field full">Alamat billing<textarea name="billing_address" rows="3" placeholder="Alamat legal/billing untuk invoice">{{ old('billing_address') }}</textarea></label>
            <div class="form-note full"><i class="bi bi-receipt"></i> Customer non-PKP dicatat untuk status customer, bukan otomatis bebas PPN. Yang membuat pajak 0 adalah Tidak kena pajak atau Dibebaskan pajak.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Provisioning modul</span>
                <p>Pilih modul awal. Setiap modul tenant tetap disiapkan dengan database dan storage terpisah.</p>
            </div>
            <div class="choice-grid">
                @foreach($modules as $module)
                    <label class="choice-card">
                        <input type="checkbox" name="modules[]" value="{{ $module->id }}" @checked(in_array($module->id, old('modules', [])))>
                        <span class="choice-check"><i class="bi bi-check2"></i></span>
                        <span class="choice-content">
                            <span class="choice-title">{{ $module->name }}</span>
                            <span class="choice-desc">{{ $module->description ?: 'Database dan storage modul dipisahkan per tenant.' }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <div class="form-note"><i class="bi bi-info-circle"></i> Tenant dibuat dalam status pending. Modul tetap nonaktif sampai domain diverifikasi dan resource selesai diprovisioning.</div>
        </div>
        <div class="form-actions"><button class="btn" type="submit" data-loading-text="Membuat tenant..."><i class="bi bi-plus-circle"></i> Buat registry tenant</button></div>
    </form>
    <script>
        document.querySelectorAll('[data-tenant-domain-form]').forEach(function (form) {
            const segmentInput = form.querySelector('[data-billing-segment]');
            const profileInput = form.querySelector('[data-billing-profile]');

            if (segmentInput && profileInput) {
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
            }
        });
    </script>
    @if($baseDomain)
        <script>
            document.querySelectorAll('[data-tenant-domain-form]').forEach(function (form) {
                const slugInput = form.querySelector('[data-tenant-slug]');
                const hostInput = form.querySelector('[data-tenant-host]');
                const preview = form.querySelector('[data-default-domain-preview]');
                const baseDomain = @json($baseDomain);
                if (! slugInput || ! hostInput || ! preview) return;

                const normalizeSlug = function (value) {
                    return value.toLowerCase().trim().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');
                };
                const syncPreview = function () {
                    const slug = normalizeSlug(slugInput.value) || '{slug}';
                    preview.textContent = slug + '.' + baseDomain;
                };

                slugInput.addEventListener('input', syncPreview);
                syncPreview();
            });
        </script>
    @endif
</x-central.layouts.app>
