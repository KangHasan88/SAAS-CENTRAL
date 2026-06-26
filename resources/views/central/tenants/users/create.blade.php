<x-central.layouts.app :title="'Tambah User: '.$tenant->name">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}"><i class="bi bi-arrow-left"></i> Kembali</a></x-slot:topAction>

    <form method="post" action="{{ route('central.tenants.users.store', $tenant) }}" class="card form-card form-grid" data-submit-once>
        @csrf
        <div class="form-intro"><h2>Registry user tenant</h2><div class="muted">Daftarkan identitas dan peran awal user khusus untuk {{ $tenant->name }}.</div></div>
        <div class="form-section">
            <div class="form-section-head"><span class="section-kicker">Identitas user</span><p>Email unik hanya di dalam tenant ini dan dinormalisasi menjadi lowercase.</p></div>
            <label class="field"><span>Nama lengkap</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="off" required></label>
            <label class="field full"><span>Peran awal</span><select name="role" required><option value="tenant_admin" @selected(old('role') === 'tenant_admin')>Tenant Admin</option><option value="manager" @selected(old('role') === 'manager')>Manager</option><option value="member" @selected(old('role', 'member') === 'member')>Member</option></select><small class="muted">Permission rinci per modul akan dikelola setelah role/permission tenant tersedia.</small></label>
            <div class="field full">
                <span>Status awal</span>
                <label class="choice-card choice-card-inline">
                    <input type="checkbox" name="activate_now" value="1" @checked(old('activate_now'))>
                    <span class="choice-check"><i class="bi bi-check2"></i></span>
                    <span class="choice-content"><span class="choice-title">Aktifkan setelah dibuat</span><span class="choice-desc">Gunakan untuk user tenant pertama agar portal siap login setelah password sementara diset.</span></span>
                </label>
            </div>
            <div class="form-note"><i class="bi bi-info-circle"></i> Jika tidak diaktifkan langsung, user masuk status invited dan bisa diaktifkan dari halaman daftar user.</div>
        </div>
        <div class="form-section">
            <div class="form-section-head"><span class="section-kicker">Credential awal</span><p>Opsional. Jika diisi, password akan di-hash dan user wajib menggantinya saat login tenant pertama kali.</p></div>
            <label class="field"><span>Temporary password</span><input name="temporary_password" type="password" minlength="12" maxlength="128" autocomplete="new-password"></label>
            <label class="field"><span>Konfirmasi temporary password</span><input name="temporary_password_confirmation" type="password" minlength="12" maxlength="128" autocomplete="new-password"></label>
            <div class="form-note"><i class="bi bi-shield-lock"></i> Jangan kirim password lewat channel publik. Gunakan password sementara yang kuat dan rotasi saat tenant auth aktif.</div>
        </div>
        <div class="form-actions"><button class="btn" type="submit" data-loading-text="Mendaftarkan..."><i class="bi bi-person-plus"></i> Daftarkan user</button><a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}">Batal</a></div>
    </form>
</x-central.layouts.app>
