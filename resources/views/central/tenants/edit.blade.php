<x-central.layouts.app title="Edit Tenant">
    <x-slot:topAction><div class="actions"><a class="btn secondary" href="{{ route('central.tenants.show', $tenant) }}"><i class="bi bi-arrow-left"></i> Kembali</a></div></x-slot:topAction>
    <form class="card form-card form-grid" method="post" action="{{ route('central.tenants.update', $tenant) }}">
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
            <div class="form-note"><i class="bi bi-shield-check"></i> Mengganti domain utama akan mengubah statusnya menjadi belum terverifikasi. Status aktif tenant tidak diubah otomatis.</div>
        </div>
        <div class="form-actions"><button class="btn" type="submit"><i class="bi bi-check-circle"></i> Simpan perubahan</button><a class="btn secondary" href="{{ route('central.tenants.show', $tenant) }}">Batal</a></div>
    </form>
</x-central.layouts.app>
