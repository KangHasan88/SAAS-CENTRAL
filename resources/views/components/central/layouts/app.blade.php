<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Central' }} · UsahaUp</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,sans-serif;color:#172033;background:#f4f7fb}*{box-sizing:border-box}body{margin:0}a{color:inherit}.shell{display:grid;grid-template-columns:240px 1fr;min-height:100vh}.sidebar{background:#10233f;color:#fff;padding:28px 20px}.brand{font-size:22px;font-weight:800;margin-bottom:34px}.nav{display:grid;gap:8px}.nav a{padding:11px 13px;border-radius:9px;text-decoration:none}.nav a:hover{background:#1c3a63}.content{padding:30px}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:26px}.topbar h1{margin:0;font-size:26px}.card{background:#fff;border:1px solid #dce5ef;border-radius:14px;padding:20px;box-shadow:0 5px 20px rgba(20,44,75,.04)}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}.metric strong{display:block;font-size:30px;margin-top:8px}.muted{color:#68778c}.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:9px;padding:10px 15px;background:#1769e0;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}.btn.secondary{background:#eaf1fb;color:#21446e}.btn.danger{background:#b42318}.btn:disabled{cursor:not-allowed;opacity:.45}.table{width:100%;border-collapse:collapse}.table th,.table td{text-align:left;border-bottom:1px solid #e6edf5;padding:13px 10px}.badge{display:inline-block;border-radius:999px;padding:4px 9px;background:#eaf1fb;font-size:12px;font-weight:700}.badge.active,.badge.ready{background:#dcfce7;color:#166534}.badge.pending{background:#fef3c7;color:#92400e}.badge.suspended,.badge.missing{background:#fee2e2;color:#991b1b}.alert{padding:12px 14px;border-radius:9px;margin-bottom:18px;background:#dcfce7;color:#166534}.alert.error{background:#fee2e2;color:#991b1b}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.field{display:grid;gap:7px}.field.full{grid-column:1/-1}.field input,.field select{width:100%;padding:11px;border:1px solid #cbd7e5;border-radius:8px;background:#fff}.checks{display:flex;gap:16px;flex-wrap:wrap}.actions{display:flex;gap:8px;align-items:center}.logout{background:none;border:0;color:#fff;cursor:pointer;padding:0}@media(max-width:900px){.shell{grid-template-columns:1fr}.sidebar{display:none}.grid{grid-template-columns:1fr 1fr}.content{padding:18px}}@media(max-width:560px){.grid,.form-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">UsahaUp Central</div>
        <nav class="nav">
            <a href="{{ route('central.dashboard') }}">Dashboard</a>
            @if(auth()->user()->hasCentralPermission('central.tenants.manage'))<a href="{{ route('central.tenants.index') }}">Tenant</a>@endif
            @if(auth()->user()->hasCentralPermission('central.modules.manage'))<a href="{{ route('central.modules.index') }}">Modul</a>@endif
            @if(auth()->user()->hasCentralPermission('central.audit.view'))<a href="{{ route('central.audit-logs.index') }}">Audit Log</a>@endif
        </nav>
        <form method="post" action="{{ route('central.logout') }}" style="margin-top:36px">
            @csrf
            <button class="logout" type="submit">Keluar · {{ auth()->user()->name }}</button>
        </form>
    </aside>
    <main class="content">
        <header class="topbar">
            <h1>{{ $heading ?? $title ?? 'Central' }}</h1>
            {{ $topAction ?? '' }}
        </header>
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div class="alert error"><strong>Permintaan belum dapat diproses.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        {{ $slot }}
    </main>
</div>
</body>
</html>
