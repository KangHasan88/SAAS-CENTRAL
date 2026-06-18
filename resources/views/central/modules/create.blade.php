<x-central.layouts.app title="Tambah Modul">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.modules.index') }}">Kembali</a></x-slot:topAction>

    <div class="card">
        <form method="post" action="{{ route('central.modules.store') }}" class="form-grid">
            @csrf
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
            <label class="field" style="align-self:end">
                <span>Status</span>
                <span class="checks"><label><input type="checkbox" name="is_available" value="1" @checked(old('is_available', true))> Available untuk tenant</label></span>
            </label>
            <label class="field full">
                <span>Deskripsi</span>
                <input name="description" value="{{ old('description') }}" placeholder="Deskripsi singkat modul">
            </label>
            <div class="field full"><button class="btn" type="submit">Simpan modul</button></div>
        </form>
    </div>
</x-central.layouts.app>
