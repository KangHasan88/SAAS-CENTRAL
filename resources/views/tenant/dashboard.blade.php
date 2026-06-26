<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tenant Dashboard</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('tenant.partials.shell-styles')
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <h1>{{ $tenant->name }}</h1>
            <span>Portal tenant</span>
        </div>
        <form method="post" action="{{ route('tenant.logout') }}">
            @csrf
            <button class="logout" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
        </form>
    </header>
    <main class="content">
        @php($remoteModuleCount = $modules->filter(fn ($assignment) => $assignment->module->isRemote())->count())
        @php($embeddedModuleCount = $modules->count() - $remoteModuleCount)
        @if(session('status'))
            <section class="card spaced"><span class="badge">{{ session('status') }}</span></section>
        @endif
        <section class="card dashboard-hero">
            <div>
                <span class="badge"><i class="bi bi-shield-check"></i> Authenticated</span>
                <h2>Halo, {{ $tenantUser->name }}</h2>
                <p class="muted">Role: {{ str($tenantUser->role())->replace('_', ' ')->title() }}. Dashboard tenant hanya menampilkan modul aktif, belum expired, dan tersedia di platform.</p>
                @if($tenantUser->password_must_be_changed)
                    <p class="muted"><i class="bi bi-shield-lock"></i> User ini masih wajib mengganti password saat fitur rotasi password tenant diaktifkan.</p>
                @endif
            </div>
            <div class="hero-actions">
                <span class="badge {{ $remoteModuleCount > 0 ? 'warning' : '' }}">{{ $modules->count() }} modul</span>
                <span class="badge">{{ $tenant->timezone }}</span>
            </div>
            <div class="metric-grid full-row">
                <div class="metric"><span>Modul siap</span><strong>{{ $modules->count() }}</strong></div>
                <div class="metric"><span>Embedded</span><strong>{{ $embeddedModuleCount }}</strong></div>
                <div class="metric"><span>Remote</span><strong>{{ $remoteModuleCount }}</strong></div>
                <div class="metric"><span>Segera expired</span><strong>{{ $expiringSoonCount }}</strong></div>
            </div>
        </section>
        <section class="portal-guide spaced">
            <div class="portal-guide-item">
                <span class="portal-guide-icon"><i class="bi bi-window-sidebar"></i></span>
                <div>
                    <strong>Embedded tetap di portal</strong>
                    <p>Modul embedded dibuka langsung dari portal tenant ini dengan session tenant yang sama.</p>
                </div>
            </div>
            <div class="portal-guide-item">
                <span class="portal-guide-icon"><i class="bi bi-hdd-network"></i></span>
                <div>
                    <strong>Remote memakai signed launch</strong>
                    <p>Modul remote dibuka ke service/VPS modul dengan URL bertanda tangan, tanpa menampilkan secret di browser.</p>
                </div>
            </div>
            <div class="portal-guide-item">
                <span class="portal-guide-icon"><i class="bi bi-shield-check"></i></span>
                <div>
                    <strong>Akses dicek otomatis</strong>
                    <p>Tombol modul hanya aktif jika tenant aktif, modul enabled, database/storage siap, dan belum expired.</p>
                </div>
            </div>
        </section>
        <section class="card spaced">
            <h2>Modul tersedia untuk tenant</h2>
            <p class="muted">Setiap modul memakai database dan storage yang terpisah sesuai provisioning tenant.</p>
            <div class="module-grid">
                @forelse($modules as $assignment)
                    @php($access = $moduleAccess->get($assignment->getKey()))
                    <article class="module-card">
                        <div class="module-card-body">
                            <div class="module-card-head">
                                <div class="module-title">
                                    <span class="module-icon"><i class="bi {{ $assignment->module->isRemote() ? 'bi-hdd-network' : 'bi-grid' }}"></i></span>
                                    <div>
                                        <h3>{{ $assignment->module->name }}</h3>
                                        <div class="muted">{{ $assignment->module->key }}</div>
                                    </div>
                                </div>
                                <span class="badge {{ ! $access->allowed ? 'missing' : ($assignment->module->isRemote() ? 'pending' : '') }}">{{ ! $access->allowed ? 'Gangguan' : ($assignment->module->isRemote() ? 'Remote' : 'Embedded') }}</span>
                            </div>
                            <div class="readiness">
                                <div class="readiness-item"><span>Database</span><strong>{{ $assignment->databaseConnection?->provisioned_at ? 'Siap' : 'Belum siap' }}</strong></div>
                                <div class="readiness-item"><span>Storage</span><strong>{{ $assignment->storage?->isReady() ? 'Siap' : 'Belum siap' }}</strong></div>
                            </div>
                            <p class="muted">{{ $assignment->expires_at ? 'Akses berlaku sampai '.$assignment->expires_at->timezone($tenant->timezone)->format('d M Y H:i') : 'Akses tanpa batas waktu.' }}</p>
                            @if($assignment->module->isRemote() && $access->allowed)
                                <p class="remote-note"><i class="bi bi-lock"></i> Akses remote memakai signed launch URL dan dicatat di audit log.</p>
                            @endif
                            @if(! $access->allowed)<p class="module-warning"><i class="bi {{ $access->icon }}"></i> {{ $access->message }}</p>@endif
                        </div>
                        <a class="btn {{ ! $access->allowed ? 'danger' : '' }}" href="{{ $launchResolver->url($assignment, $tenantUser) }}" @if($assignment->module->isRemote() && $access->allowed) target="_blank" rel="noopener" @endif><i class="bi {{ $access->allowed ? 'bi-box-arrow-up-right' : 'bi-exclamation-circle' }}"></i> {{ $access->allowed ? $launchResolver->label($assignment) : 'Lihat status modul' }}</a>
                    </article>
                @empty
                    <div class="empty-state"><i class="bi bi-grid"></i><strong>Belum ada modul aktif</strong><span>Hubungi administrator Central untuk mengaktifkan modul tenant.</span></div>
                @endforelse
            </div>
        </section>
    </main>
</body>
</html>
