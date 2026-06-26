<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $decision->title }} - {{ $tenant->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('tenant.partials.shell-styles')
</head>
<body>
<header class="topbar">
    <div class="brand"><h1>{{ $tenant->name }}</h1><span>Portal tenant / {{ $module?->name ?? 'Modul' }}</span></div>
    <a class="btn" href="{{ route('tenant.dashboard') }}"><i class="bi bi-arrow-left"></i> Kembali ke dashboard</a>
</header>
<main class="module-access-error">
    <section class="card module-access-panel">
        <div class="module-access-icon"><i class="bi {{ $decision->icon }}"></i></div>
        <span class="badge missing">Modul belum dapat dibuka</span>
        <h2>{{ $decision->title }}</h2>
        <p class="muted">{{ $decision->message }}</p>
        <section class="security-note"><i class="bi bi-info-circle"></i> {{ $decision->guidance }}</section>
        <div class="action-row" style="justify-content:center"><a class="btn primary" href="{{ route('tenant.dashboard') }}"><i class="bi bi-grid"></i> Dashboard tenant</a></div>
        <span class="module-access-code">Referensi: {{ $decision->reason }} / HTTP {{ $decision->status }}</span>
    </section>
</main>
</body>
</html>
