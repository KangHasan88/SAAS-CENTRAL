<x-central.layouts.app title="Tambah Modul">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.modules.index') }}">Kembali</a></x-slot:topAction>

    <div class="card">
        <form method="post" action="{{ route('central.modules.store') }}" class="form-card form-grid">
            @csrf
            <div class="form-intro">
                <h2>Registry modul</h2>
                <div class="muted">Modul di registry dapat dipakai oleh tenant mana pun, termasuk modul baru di luar contoh awal.</div>
            </div>
            <label class="field">
                <span>Key modul</span>
                <input name="key" value="{{ old('key') }}" placeholder="contoh: hris" required>
                <small class="muted">Key dipakai untuk routing, database, dan storage. Buat lowercase dan stabil.</small>
            </label>
            <label class="field">
                <span>Nama</span>
                <input name="name" value="{{ old('name') }}" placeholder="HRIS" required>
            </label>
            <label class="field">
                <span>Urutan</span>
                <input name="sort_order" type="number" min="0" value="{{ old('sort_order', 100) }}" required>
            </label>
            <label class="field full">
                <span>Deskripsi</span>
                <input name="description" value="{{ old('description') }}" placeholder="Deskripsi singkat modul">
            </label>
            <div class="field full">
                <span>Status modul</span>
                <label class="choice-card choice-card-inline">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', true))>
                    <span class="choice-check"><i class="bi bi-check2"></i></span>
                    <span class="choice-content">
                        <span class="choice-title">Available untuk tenant</span>
                        <span class="choice-desc">Jika aktif, modul dapat dipilih saat provisioning tenant.</span>
                    </span>
                </label>
            </div>
            <div class="form-actions"><button class="btn" type="submit"><i class="bi bi-check2-circle"></i> Simpan modul</button></div>
        </form>
    </div>
</x-central.layouts.app>
