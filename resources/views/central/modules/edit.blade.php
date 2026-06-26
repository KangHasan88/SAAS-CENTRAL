<x-central.layouts.app :title="'Edit Modul: '.$module->name">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.modules.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a></x-slot:topAction>

    <form method="post" action="{{ route('central.modules.update', $module) }}" class="card form-card form-grid" data-submit-once data-deployment-form onsubmit="if ({{ $module->is_available ? 'true' : 'false' }} && ! this.elements.is_available.checked) return confirm('Nonaktifkan modul ini pada level platform? Modul tidak dapat diprovisioning atau diaktifkan sampai tersedia kembali.')">
        @csrf
        @method('put')
        <div class="form-intro">
            <h2>Metadata modul</h2>
            <div class="muted">Perbarui informasi katalog dan availability tanpa mengubah identitas teknis modul.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Deployment modul</span>
                <p>Gunakan embedded untuk modul internal, remote service untuk modul yang berjalan di service/VPS sendiri.</p>
            </div>
            <label class="field span-4">
                <span>Mode deployment</span>
                <select name="deployment_mode" required data-deployment-mode>
                    <option value="embedded" @selected(old('deployment_mode', $module->deployment_mode ?? 'embedded') === 'embedded')>Embedded</option>
                    <option value="remote" @selected(old('deployment_mode', $module->deployment_mode ?? 'embedded') === 'remote')>Remote service</option>
                </select>
            </label>
            <div class="embedded-mode-note" data-embedded-mode-note>
                <i class="bi bi-hdd-stack"></i>
                <div><strong>Embedded mode</strong>Modul berjalan di Laravel SaaS utama, jadi tidak membutuhkan endpoint remote untuk launch atau health check.</div>
            </div>
            <div class="remote-config-panel" data-remote-config-panel>
                <label class="field span-8">
                    <span>Remote base URL</span>
                    <input name="remote_base_url" value="{{ old('remote_base_url', $module->remote_base_url) }}" placeholder="https://module-service.example.com" maxlength="255">
                    <small class="muted">Wajib saat mode remote. Pakai origin service modul tanpa trailing path.</small>
                </label>
                <label class="field span-4">
                    <span>Health path</span>
                    <input name="remote_health_path" value="{{ old('remote_health_path', $module->remote_health_path ?? '/health') }}" maxlength="120" pattern="/[A-Za-z0-9_\-/.]*">
                </label>
                <label class="field span-4">
                    <span>Launch path</span>
                    <input name="remote_launch_path" value="{{ old('remote_launch_path', $module->remote_launch_path ?? '/sso/launch') }}" maxlength="120" pattern="/[A-Za-z0-9_\-/.]*">
                </label>
                <label class="field span-8">
                    <span>Manifest JSON</span>
                    <textarea name="manifest_json" rows="4" placeholder='{"version":"1.0.0","features":["members","savings"]}'>{{ old('manifest_json', $module->manifest ? json_encode($module->manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                    <small class="muted">Opsional. Simpan metadata contract modul untuk fitur, permission, dan versi.</small>
                </label>
            </div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Identitas modul</span>
                <p>Key dikunci untuk menjaga konsistensi database dan storage seluruh tenant.</p>
            </div>
            <label class="field">
                <span>Key modul</span>
                <input value="{{ $module->key }}" disabled>
                <small class="muted">Identitas teknis permanen.</small>
            </label>
            <label class="field">
                <span>Nama modul</span>
                <input name="name" value="{{ old('name', $module->name) }}" maxlength="120" required>
            </label>
            <label class="field full">
                <span>Deskripsi</span>
                <textarea name="description" rows="3" maxlength="1000" placeholder="Jelaskan fungsi utama modul untuk administrator tenant.">{{ old('description', $module->description) }}</textarea>
            </label>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Ketersediaan platform</span>
                <p>Perubahan availability memengaruhi provisioning dan aktivasi modul tenant berikutnya.</p>
            </div>
            <label class="field span-4">
                <span>Urutan katalog</span>
                <input name="sort_order" type="number" min="0" max="100000" value="{{ old('sort_order', $module->sort_order) }}" required>
            </label>
            <div class="field span-8">
                <span>Status modul</span>
                <label class="choice-card choice-card-inline">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $module->is_available))>
                    <span class="choice-check"><i class="bi bi-check2"></i></span>
                    <span class="choice-content"><span class="choice-title">Available untuk tenant</span><span class="choice-desc">Modul dapat diprovisioning dan diaktifkan oleh Central.</span></span>
                </label>
            </div>
        </div>
        <div class="form-section">
            <div class="form-section-head">
                <span class="section-kicker">Pricing default modul</span>
                <p>Harga default dipakai sebagai add-on modul kecuali tenant-module memakai override nego/free.</p>
            </div>
            <label class="field span-4">
                <span>Model harga</span>
                <select name="pricing_model" required>
                    <option value="flat" @selected(old('pricing_model', $module->pricing_model ?? 'flat') === 'flat')>Flat per periode</option>
                    <option value="free" @selected(old('pricing_model', $module->pricing_model ?? 'flat') === 'free')>Free</option>
                    <option value="usage" @selected(old('pricing_model', $module->pricing_model ?? 'flat') === 'usage')>Usage based</option>
                    <option value="custom" @selected(old('pricing_model', $module->pricing_model ?? 'flat') === 'custom')>Custom / nego</option>
                </select>
            </label>
            <label class="field span-4">
                <span>Harga default</span>
                <input name="default_price_idr" type="text" inputmode="numeric" value="{{ old('default_price_idr', number_format((int) (($module->default_price_cents ?? 0) / 100), 0, ',', '.')) }}" required data-currency-input>
                <small class="muted">Isi nominal rupiah. Contoh: 5000000 = Rp 5.000.000.</small>
            </label>
            <label class="field span-4">
                <span>Currency</span>
                <input name="default_price_currency" value="{{ old('default_price_currency', $module->default_price_currency ?? 'IDR') }}" maxlength="3" required>
            </label>
            <label class="field full">
                <span>Catatan pricing</span>
                <textarea name="pricing_notes" rows="3" maxlength="1000">{{ old('pricing_notes', $module->pricing_notes) }}</textarea>
            </label>
        </div>
        <div class="form-actions"><button class="btn" type="submit" data-loading-text="Menyimpan..."><i class="bi bi-save"></i> Simpan perubahan</button><a class="btn secondary" href="{{ route('central.modules.index') }}">Batal</a></div>
    </form>
</x-central.layouts.app>
