<x-central.layouts.app title="Keamanan MFA">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-shield-check"></i></div><span class="badge ready">Ready</span></div>
            <div class="stat-value">{{ $readinessSummary['ready'] }}</div>
            <div class="stat-label">Checklist production siap</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-shield-exclamation"></i></div><span class="badge {{ $readinessSummary['blocked'] > 0 ? 'missing' : 'ready' }}">Blocked</span></div>
            <div class="stat-value">{{ $readinessSummary['blocked'] }}</div>
            <div class="stat-label">Item wajib sebelum go-live domain</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-list-check"></i></div><span class="badge">Total</span></div>
            <div class="stat-value">{{ $readinessSummary['total'] }}</div>
            <div class="stat-label">Security dan infra checks</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-person-lock"></i></div><span class="badge {{ $user->hasCentralMfa() ? 'ready' : 'pending' }}">MFA</span></div>
            <div class="stat-value">{{ $user->hasCentralMfa() ? 'On' : 'Off' }}</div>
            <div class="stat-label">Status MFA akun ini</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Production security checklist</h2>
                <p class="section-subtitle">Checklist ini read-only dan aman dipakai untuk persiapan domain/TLS. Tidak mengubah vhost, service, atau konfigurasi server.</p>
            </div>
            <span class="badge {{ $readinessSummary['blocked'] > 0 ? 'missing' : 'ready' }}">{{ $readinessSummary['blocked'] > 0 ? 'Belum ready' : 'Ready' }}</span>
        </div>
        <div class="dms-table-wrap">
            <table class="table">
                <thead><tr><th>Group</th><th>Check</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($readinessChecks as $group => $checks)
                    @foreach($checks as $check)
                        <tr>
                            <td><strong>{{ $group }}</strong></td>
                            <td>{{ $check['label'] }}</td>
                            <td><span class="badge {{ $check['ready'] ? 'ready' : 'missing' }}">{{ $check['ready'] ? 'READY' : 'BLOCKED' }}</span></td>
                            <td>{{ $check['ready'] ? '-' : $check['action'] }}</td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="form-note spaced">
            <i class="bi bi-info-circle"></i>
            Checklist ini sama dengan command <strong>php8.3 artisan saas:production-readiness</strong>. Go-live domain/TLS sebaiknya baru dilakukan saat item critical sudah ready.
        </div>
    </div>

    <div class="card form-card">
        <div class="section-header">
            <div><h2 class="section-title">Multi-factor authentication</h2><p class="section-subtitle">Lindungi akses administrator Central dengan kode TOTP dari aplikasi authenticator.</p></div>
            <span class="badge {{ $user->hasCentralMfa() ? 'ready' : 'pending' }}">{{ $user->hasCentralMfa() ? 'Aktif' : 'Belum aktif' }}</span>
        </div>

        @if($recoveryCodes)
            <div class="form-note spaced"><i class="bi bi-key"></i><div><strong>Simpan recovery codes ini sekarang.</strong><br>Setiap kode hanya dapat digunakan satu kali.</div></div>
            <pre class="settings-code">{{ implode("\n", $recoveryCodes) }}</pre>
        @endif

        @if(! $user->hasCentralMfa())
            <div class="form-section">
                <div class="form-section-head"><span class="section-kicker">1. Tambahkan akun</span><p>Masukkan secret berikut ke Google Authenticator, Microsoft Authenticator, 1Password, atau aplikasi TOTP lain.</p></div>
                <label class="field full"><span>Secret key</span><input value="{{ $secret }}" readonly></label>
                <label class="field full"><span>Provisioning URI</span><textarea rows="3" readonly>{{ $provisioningUri }}</textarea></label>
            </div>
            <form method="post" action="{{ route('central.security.mfa.confirm') }}" class="form-grid" data-submit-once>
                @csrf
                <label class="field span-4"><span>2. Kode 6 digit</span><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>@error('code')<small class="field-error">{{ $message }}</small>@enderror</label>
                <div class="form-actions full"><button class="btn" type="submit" data-loading-text="Memverifikasi..."><i class="bi bi-shield-check"></i> Aktifkan MFA</button></div>
            </form>
        @else
            <div class="form-note spaced"><i class="bi bi-shield-check"></i>MFA aktif sejak {{ $user->central_mfa_confirmed_at->timezone(config('app.timezone'))->format('d M Y H:i') }}. Login berikutnya wajib memakai kode authenticator atau recovery code.</div>
            <details class="module-settings">
                <summary><i class="bi bi-shield-x"></i> Nonaktifkan MFA</summary>
                <form method="post" action="{{ route('central.security.mfa.disable') }}" class="form-grid module-settings-form" data-submit-once onsubmit="return confirm('Nonaktifkan MFA Central?')">
                    @csrf @method('delete')
                    <label class="field"><span>Password saat ini</span><input type="password" name="password" required autocomplete="current-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>Kode authenticator baru</span><input name="code" required maxlength="6" inputmode="numeric" autocomplete="one-time-code">@error('code')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <div class="form-actions full"><button class="btn danger" type="submit" data-loading-text="Menonaktifkan..."><i class="bi bi-shield-x"></i> Nonaktifkan MFA</button></div>
                </form>
            </details>
        @endif
    </div>
</x-central.layouts.app>
