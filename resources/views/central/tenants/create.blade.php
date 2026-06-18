<x-central.layouts.app title="Tambah Tenant">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.tenants.index') }}">Kembali</a></x-slot:topAction>
    <form class="card form-grid" method="post" action="{{ route('central.tenants.store') }}">
        @csrf
        <label class="field">Nama tenant<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
        <label class="field">Slug<input name="slug" value="{{ old('slug') }}" maxlength="80" pattern="[A-Za-z0-9_-]+" required></label>
        <label class="field full">Domain tenant<input type="text" name="host" value="{{ old('host') }}" placeholder="tenant.example.com" maxlength="253" required></label>
        <label class="field">Zona waktu<select name="timezone" required><option value="Asia/Jakarta" @selected(old('timezone', 'Asia/Jakarta') === 'Asia/Jakarta')>Asia/Jakarta</option><option value="Asia/Makassar" @selected(old('timezone') === 'Asia/Makassar')>Asia/Makassar</option><option value="Asia/Jayapura" @selected(old('timezone') === 'Asia/Jayapura')>Asia/Jayapura</option></select></label>
        <div class="field full"><span>Modul yang akan diprovisioning</span><div class="checks">
            @foreach($modules as $module)
                <label><input type="checkbox" name="modules[]" value="{{ $module->id }}" @checked(in_array($module->id, old('modules', [])))> {{ $module->name }}</label>
            @endforeach
        </div></div>
        <div class="field full"><div class="muted">Tenant dibuat dalam status pending. Modul tetap nonaktif sampai database, storage, dan domain selesai diverifikasi.</div></div>
        <div class="field full"><button class="btn" type="submit">Buat registry tenant</button></div>
    </form>
</x-central.layouts.app>
