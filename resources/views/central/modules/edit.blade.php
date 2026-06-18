<x-central.layouts.app :title="'Edit Modul: '.$module->name">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.modules.index') }}">Kembali</a></x-slot:topAction>

    <div class="card">
        <form method="post" action="{{ route('central.modules.update', $module) }}" class="form-card form-grid">
            @csrf
            @method('put')
            <div class="form-intro">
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
            <label class="field full">
                <span>Deskripsi</span>
                <input name="description" value="{{ old('description', $module->description) }}">
            </label>
            <div class="field full">
                <span>Status modul</span>
                <label class="choice-card choice-card-inline">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $module->is_available))>
                    <span class="choice-check"><i class="bi bi-check2"></i></span>
                    <span class="choice-content">
                        <span class="choice-title">Available untuk tenant</span>
                        <span class="choice-desc">Jika aktif, modul dapat dipilih saat provisioning tenant.</span>
                    </span>
                </label>
            </div>
            <div class="form-actions"><button class="btn" type="submit"><i class="bi bi-save"></i> Update modul</button></div>
        </form>
    </div>
</x-central.layouts.app>
