<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Central Login · UsahaUp</title>
    <style>body{margin:0;font-family:Inter,system-ui,sans-serif;background:#10233f;color:#172033;display:grid;place-items:center;min-height:100vh}.box{width:min(420px,calc(100% - 32px));background:#fff;border-radius:18px;padding:32px;box-shadow:0 22px 70px rgba(0,0,0,.25)}h1{margin:0 0 8px}.muted{color:#68778c;margin-bottom:26px}.field{display:grid;gap:7px;margin:15px 0}input{padding:12px;border:1px solid #cbd7e5;border-radius:9px;font-size:15px}button{width:100%;border:0;border-radius:9px;padding:12px;background:#1769e0;color:#fff;font-weight:800;cursor:pointer}.error{background:#fee2e2;color:#991b1b;padding:11px;border-radius:8px}</style>
</head>
<body>
<form class="box" method="post" action="{{ route('central.login.store') }}">
    @csrf
    <h1>UsahaUp Central</h1>
    <div class="muted">Akses khusus administrator platform.</div>
    @error('email')<div class="error">{{ $message }}</div>@enderror
    <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
    <label class="field">Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button type="submit">Masuk</button>
</form>
</body>
</html>
