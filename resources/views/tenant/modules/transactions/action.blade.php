<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $action['label'] }} - {{ $section['title'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('tenant.partials.shell-styles')
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <h1>{{ $action['label'] }}</h1>
            <span>{{ $tenant->name }} / {{ $module->name }} / {{ $section['title'] }}</span>
        </div>
        <a class="btn" href="{{ route('tenant.modules.transactions.index', [$module, $section['key'] ?? 'main']) }}"><i class="bi bi-arrow-left"></i> Kembali ke transaksi</a>
    </header>
    <main class="content">
        <section class="card spaced">
            <div class="hero">
                <div class="hero-title">
                    <span class="transaction-icon"><i class="bi {{ $action['icon'] ?? $section['icon'] ?? 'bi-plus-circle' }}"></i></span>
                    <div>
                        <h2>{{ $action['label'] }}</h2>
                        <p class="muted">{{ $section['description'] }}</p>
                    </div>
                </div>
                <span class="badge pending">Input draft</span>
            </div>
            <div class="meta-grid">
                <div class="meta"><span>Tenant</span><strong>{{ $tenant->name }}</strong></div>
                <div class="meta"><span>Modul</span><strong>{{ $module->name }}</strong></div>
                <div class="meta"><span>Area transaksi</span><strong>{{ $section['title'] }}</strong></div>
            </div>
        </section>

        <section class="card spaced">
            <h2>Form transaksi</h2>
            <p class="muted">Data draft disimpan langsung ke database milik tenant dan modul ini. Status transaksi dikontrol sistem.</p>
            <form method="post" action="{{ route('tenant.modules.transactions.actions.store', [$module, $section['key'] ?? 'main', $action['key'] ?? str($action['label'] ?? 'action')->slug()]) }}">
                @csrf
                <div class="form-preview-grid">
                    @foreach($formFields as $field)
                        <label class="form-preview-field">
                            <span>{{ $field['label'] }}</span>
                            <input
                                type="text"
                                name="fields[{{ $field['key'] }}]"
                                value="{{ old('fields.'.$field['key']) }}"
                                maxlength="500"
                                required
                            >
                            @error('fields.'.$field['key'])<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    @endforeach
                </div>
                <div class="action-row">
                    <button class="btn primary" type="submit"><i class="bi bi-save"></i> Simpan draft</button>
                    <a class="btn ghost" href="{{ route('tenant.modules.transactions.index', [$module, $section['key'] ?? 'main']) }}"><i class="bi bi-table"></i> Lihat daftar</a>
                </div>
            </form>
        </section>

        <section class="security-note">
            <i class="bi bi-shield-lock"></i>
            Aksi ini hanya bisa dibuka jika tenant aktif, modul enabled, belum expired, database siap, dan storage siap.
        </section>
    </main>
</body>
</html>
