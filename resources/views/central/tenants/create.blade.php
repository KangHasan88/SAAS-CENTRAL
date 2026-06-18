<x-central.layouts.app title="Tambah Tenant">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.tenants.index') }}">Kembali</a></x-slot:topAction>
    <form class="card form-card form-grid" method="post" action="{{ route('central.tenants.store') }}">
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
            <label class="field">Slug<input name="slug" value="{{ old('slug') }}" maxlength="80" pattern="[A-Za-z0-9_-]+" required></label>
            <label class="field span-8">Domain tenant<input type="text" name="host" value="{{ old('host') }}" placeholder="tenant.example.com" maxlength="253" required></label>
            <label class="field span-4">Zona waktu<select name="timezone" required><option value="Asia/Jakarta" @selected(old('timezone', 'Asia/Jakarta') === 'Asia/Jakarta')>Asia/Jakarta</option><option value="Asia/Makassar" @selected(old('timezone') === 'Asia/Makassar')>Asia/Makassar</option><option value="Asia/Jayapura" @selected(old('timezone') === 'Asia/Jayapura')>Asia/Jayapura</option></select></label>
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
                            @if($module->description)
                                <span class="choice-desc">{{ $module->description }}</span>
                            @else
                                <span class="choice-desc">Database dan storage modul dipisahkan per tenant.</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            <div class="form-note"><i class="bi bi-info-circle"></i> Tenant dibuat dalam status pending. Modul tetap nonaktif sampai database, storage, dan domain selesai diverifikasi.</div>
        </div>
        <div class="form-actions"><button class="btn" type="submit"><i class="bi bi-plus-circle"></i> Buat registry tenant</button></div>
    </form>
</x-central.layouts.app>
