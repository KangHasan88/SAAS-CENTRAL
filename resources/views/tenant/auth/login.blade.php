<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tenant Login</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:linear-gradient(180deg,#f8fafc 0%,#edf4ff 100%);color:#1e293b}.login-card{width:min(420px,calc(100vw - 32px));background:#fff;border:1px solid #d8e2ee;border-radius:8px;box-shadow:0 18px 44px rgba(15,23,42,.10);padding:1.4rem}.brand{display:flex;gap:.75rem;align-items:center;margin-bottom:1.2rem}.brand-mark{width:42px;height:42px;border-radius:8px;display:grid;place-items:center;background:linear-gradient(135deg,#071a3d,#123b7a);color:#fff;font-weight:800}.brand h1{margin:0;font-size:1.1rem;color:#071a3d}.brand p{margin:.25rem 0 0;color:#64748b;font-size:.82rem}.form-group{margin-bottom:1rem}.form-label{display:block;margin-bottom:.3rem;font-size:.78rem;font-weight:700;color:#334155}.form-control{width:100%;min-height:40px;border:1px solid #c6d3e1;border-radius:8px;padding:.55rem .75rem;font-size:.86rem;box-sizing:border-box}.btn{width:100%;min-height:40px;border:0;border-radius:8px;color:#fff;font-weight:800;background:linear-gradient(135deg,#071a3d,#123b7a);cursor:pointer}.error{margin-bottom:1rem;padding:.75rem;background:#fee2e2;color:#991b1b;border-radius:8px;font-size:.8rem}.tenant-pill{display:inline-flex;margin-bottom:1rem;padding:.25rem .6rem;border-radius:999px;border:1px solid #d8e2ee;color:#475569;font-size:.76rem;font-weight:700}
    </style>
</head>
<body>
    <main class="login-card">
        <div class="brand">
            <div class="brand-mark">T</div>
            <div>
                <h1>Portal Tenant</h1>
                <p>Akses khusus user tenant.</p>
            </div>
        </div>
        <div class="tenant-pill"><i class="bi bi-building"></i>&nbsp;{{ $tenant->name }}</div>

        @error('email')<div class="error">{{ $message }}</div>@enderror

        <form method="post" action="{{ route('tenant.login.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" required autocomplete="current-password">
            </div>
            <button class="btn" type="submit"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
        </form>
    </main>
</body>
</html>
