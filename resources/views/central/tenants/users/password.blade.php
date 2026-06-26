<x-central.layouts.app :title="'Reset Password: '.$tenantUser->name">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}"><i class="bi bi-arrow-left"></i> Kembali</a></x-slot:topAction>

    <form method="post" action="{{ route('central.tenants.users.password.update', [$tenant, $tenantUser]) }}" class="card form-card form-grid" data-submit-once>
        @csrf
        @method('put')
        <div class="form-intro">
            <h2>Reset password tenant user</h2>
            <div class="muted">{{ $tenantUser->name }} - {{ $tenantUser->email }}</div>
        </div>
        <div class="form-section">
            <div class="form-section-head"><span class="section-kicker">Credential tenant</span><p>Password disimpan dalam bentuk hash dan tidak dicatat di audit log.</p></div>
            <label class="field"><span>Password baru</span><input name="password" type="password" minlength="12" maxlength="128" autocomplete="new-password" required></label>
            <label class="field"><span>Konfirmasi password baru</span><input name="password_confirmation" type="password" minlength="12" maxlength="128" autocomplete="new-password" required></label>
            <div class="form-note"><i class="bi bi-shield-lock"></i> Setelah reset, user ditandai wajib mengganti password saat login tenant pertama kali.</div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit" data-loading-text="Mereset..."><i class="bi bi-key"></i> Reset password</button>
            <a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}">Batal</a>
        </div>
    </form>
</x-central.layouts.app>
