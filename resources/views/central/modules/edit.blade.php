<x-central.layouts.app :title="'Edit Modul: '.$module->name">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.modules.index') }}">Kembali</a></x-slot:topAction>

    <div class="card">
        <form method="post" action="{{ route('central.modules.update', $module) }}" class="form-grid">
            @csrf
            @method('put')
            <div class="field full">
                <h2>Metadata modul</h2>
                <div class="muted">Ubah nama, deskripsi, urutan, dan availability platform tanpa mengubah key teknis.</div>
            </div>
            <label class="field">
                <span>Key modul</span>
                <input value="{{ $module->key }}" disabled>
                <small class="muted">Key dikunci supaya database dan storage tenant-modul tetap konsisten.</small>
            </label>
            <label class="field">
                <span>Nama</span>
                <input name="name" value="{{ old('name', $module->name) }}" required>
            </label>
            <label class="field">
                <span>Urutan</span>
                <input name="sort_order" type="number" min="0" value="{{ old('sort_order', $module->sort_order) }}" required>
            </label>
            <label class="field" style="align-self:end">
                <span>Status</span>
                <span class="checks"><label><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $module->is_available))> Available untuk tenant</label></span>
            </label>
            <label class="field full">
                <span>Deskripsi</span>
                <input name="description" value="{{ old('description', $module->description) }}">
            </label>
            <div class="field full"><div class="actions"><button class="btn" type="submit"><i class="bi bi-save"></i> Update modul</button></div></div>
        </form>
    </div>
</x-central.layouts.app>
