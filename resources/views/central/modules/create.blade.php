<x-central.layouts.app title="Tambah Modul">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.modules.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a></x-slot:topAction>

    <form method="post" action="{{ route('central.modules.store') }}" class="card form-card form-grid" data-submit-once data-deployment-form>
        @csrf
        <div class="form-intro">
            <h2>Registry modul</h2>
            <div class="muted">Daftarkan modul generik yang dapat dipilih tenant tanpa membatasi katalog pada modul awal.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Deployment modul</span>
                <p>Modul bisa berjalan embedded di platform utama atau remote di service/VPS sendiri.</p>
            </div>
            <label class="field span-4">
                <span>Mode deployment</span>
                <select name="deployment_mode" required data-deployment-mode>
                    <option value="embedded" @selected(old('deployment_mode', 'embedded') === 'embedded')>Embedded</option>
                    <option value="remote" @selected(old('deployment_mode') === 'remote')>Remote service</option>
                </select>
            </label>
            <div class="embedded-mode-note" data-embedded-mode-note>
                <i class="bi bi-hdd-stack"></i>
                <div><strong>Embedded mode</strong>Modul berjalan di Laravel SaaS utama, jadi tidak membutuhkan endpoint remote untuk launch atau health check.</div>
            </div>
            <div class="remote-config-panel" data-remote-config-panel>
                <label class="field span-8">
                    <span>Remote base URL</span>
                    <input name="remote_base_url" value="{{ old('remote_base_url') }}" placeholder="https://module-service.example.com" maxlength="255">
                    <small class="muted">Wajib untuk remote service. Pakai origin service modul tanpa trailing path.</small>
                </label>
                <label class="field span-4">
                    <span>Health path</span>
                    <input name="remote_health_path" value="{{ old('remote_health_path', '/health') }}" maxlength="120" pattern="/[A-Za-z0-9_\-/.]*">
                </label>
                <label class="field span-4">
                    <span>Launch path</span>
                    <input name="remote_launch_path" value="{{ old('remote_launch_path', '/sso/launch') }}" maxlength="120" pattern="/[A-Za-z0-9_\-/.]*">
                </label>
                <label class="field span-8">
                    <span>Manifest JSON</span>
                    <textarea name="manifest_json" rows="4" placeholder='{"version":"1.0.0","features":["members","savings"]}'>{{ old('manifest_json') }}</textarea>
                    <small class="muted">Opsional. Simpan metadata contract modul untuk fitur, permission, dan versi.</small>
                </label>
            </div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Identitas modul</span>
                <p>Key menjadi identitas teknis untuk routing, database, dan storage. Setelah dibuat, key tidak dapat diubah.</p>
            </div>
            <label class="field">
                <span>Key modul</span>
                <input name="key" value="{{ old('key') }}" placeholder="contoh: learning_management" maxlength="80" pattern="[a-z0-9_-]+" required>
                <small class="muted">Gunakan huruf kecil, angka, strip, atau underscore.</small>
            </label>
            <label class="field">
                <span>Nama modul</span>
                <input name="name" value="{{ old('name') }}" placeholder="Learning Management" maxlength="120" required>
            </label>
            <label class="field full">
                <span>Deskripsi</span>
                <textarea name="description" rows="3" maxlength="1000" placeholder="Jelaskan fungsi utama modul untuk administrator tenant.">{{ old('description') }}</textarea>
            </label>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Ketersediaan platform</span>
                <p>Atur urutan katalog dan tentukan apakah modul langsung tersedia untuk provisioning tenant.</p>
            </div>
            <label class="field span-4">
                <span>Urutan katalog</span>
                <input name="sort_order" type="number" min="0" max="100000" value="{{ old('sort_order', 100) }}" required>
            </label>
            <div class="field span-8">
                <span>Status modul</span>
                <label class="choice-card choice-card-inline">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', true))>
                    <span class="choice-check"><i class="bi bi-check2"></i></span>
                    <span class="choice-content"><span class="choice-title">Available untuk tenant</span><span class="choice-desc">Modul dapat diprovisioning dan diaktifkan oleh Central.</span></span>
                </label>
            </div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Pricing default modul</span>
                <p>Harga ini menjadi default add-on modul. Di tenant tertentu tetap bisa dioverride sebagai harga nego atau digratiskan.</p>
            </div>
            <label class="field span-4">
                <span>Model harga</span>
                <select name="pricing_model" required>
                    <option value="flat" @selected(old('pricing_model', 'flat') === 'flat')>Flat per periode</option>
                    <option value="free" @selected(old('pricing_model') === 'free')>Free</option>
                    <option value="usage" @selected(old('pricing_model') === 'usage')>Usage based</option>
                    <option value="custom" @selected(old('pricing_model') === 'custom')>Custom / nego</option>
                </select>
            </label>
            <label class="field span-4">
                <span>Harga default</span>
                <input name="default_price_idr" type="text" inputmode="numeric" value="{{ old('default_price_idr', 0) }}" required data-currency-input>
                <small class="muted">Isi nominal rupiah. Contoh: 5000000 = Rp 5.000.000.</small>
            </label>
            <label class="field span-4">
                <span>Currency</span>
                <input name="default_price_currency" value="{{ old('default_price_currency', 'IDR') }}" maxlength="3" required>
            </label>
            <label class="field full">
                <span>Catatan pricing</span>
                <textarea name="pricing_notes" rows="3" maxlength="1000" placeholder="Contoh: harga default belum termasuk extra storage.">{{ old('pricing_notes') }}</textarea>
            </label>
        </div>
        <div class="form-actions"><button class="btn" type="submit" data-loading-text="Menyimpan..."><i class="bi bi-check2-circle"></i> Simpan modul</button></div>
    </form>
</x-central.layouts.app>
