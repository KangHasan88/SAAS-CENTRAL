<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $record->reference }} - {{ $module->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('tenant.partials.shell-styles')
</head>
<body>
<header class="topbar">
    <div class="brand"><h1>Detail transaksi</h1><span>{{ $tenant->name }} / {{ $module->name }} / {{ $section['title'] }}</span></div>
    <a class="btn" href="{{ route('tenant.modules.transactions.index', [$module, $section['key']]) }}"><i class="bi bi-arrow-left"></i> Kembali</a>
</header>
    <main class="content">
    @if(session('success'))<div class="flash success"><i class="bi bi-check-circle"></i>{{ session('success') }}</div>@endif
    @if($errors->has('transaction'))<div class="flash error"><i class="bi bi-exclamation-circle"></i>{{ $errors->first('transaction') }}</div>@endif
    @if($errors->has('attachment'))<div class="flash error"><i class="bi bi-exclamation-circle"></i>{{ $errors->first('attachment') }}</div>@endif
    <section class="card spaced">
        <div class="hero">
            <div class="hero-title"><span class="transaction-icon"><i class="bi bi-receipt"></i></span><div><h2>{{ $record->reference }}</h2><p class="muted">Dibuat {{ \Illuminate\Support\Carbon::parse($record->created_at)->timezone($tenant->timezone)->format('d M Y H:i') }}</p></div></div>
            <span class="badge status-{{ $record->status }}">{{ $record->status }}</span>
        </div>
        <div class="metric-grid">
            <div class="metric"><span>Area</span><strong>{{ $section['title'] }}</strong></div>
            <div class="metric"><span>Aksi awal</span><strong>{{ $record->action_key }}</strong></div>
            <div class="metric"><span>Status</span><strong>{{ $record->status }}</strong></div>
        </div>
    </section>
    <section class="card spaced">
        <h2>Data transaksi</h2><p class="muted">Data bisnis tetap tersimpan di database modul milik tenant ini.</p>
        <form method="post" action="{{ route('tenant.modules.transactions.update', [$module, $section['key'], $record->id]) }}">
            @csrf @method('put')
            <div class="form-preview-grid">
                @foreach($formFields as $field)
                    <label class="form-preview-field"><span>{{ $field['label'] }}</span><input name="fields[{{ $field['key'] }}]" value="{{ old('fields.'.$field['key'], data_get($record->payload, $field['key'])) }}" @disabled(!$canEdit) required maxlength="500">@error('fields.'.$field['key'])<small class="field-error">{{ $message }}</small>@enderror</label>
                @endforeach
            </div>
            @if($canEdit)<div class="action-row"><button class="btn primary" type="submit"><i class="bi bi-save"></i> Simpan perubahan</button></div>@endif
        </form>
    </section>
    <section class="card spaced">
        <h2>Attachment</h2><p class="muted">File disimpan di storage tenant-module ini dan hanya dapat dibuka oleh pemilik transaksi atau tenant admin.</p>
        @if($canEdit)
            <form class="attachment-upload" method="post" action="{{ route('tenant.modules.transactions.attachments.store', [$module, $section['key'], $record->id]) }}" enctype="multipart/form-data">
                @csrf
                <label class="form-preview-field">
                    <span>Upload file</span>
                    <input type="file" name="attachment" required>
                    <small class="muted">PDF, JPG, PNG, atau TXT. Maksimum {{ (int) config('tenancy.attachments.max_kb', 5120) / 1024 }} MB. File melewati security scan sebelum disimpan.</small>
                </label>
                <button class="btn primary" type="submit"><i class="bi bi-cloud-arrow-up"></i> Upload attachment</button>
            </form>
        @endif
        <div class="attachment-list">
            @forelse($attachments as $attachment)
                <div class="attachment-item">
                    <span class="attachment-icon"><i class="bi bi-paperclip"></i></span>
                    <div>
                        <strong>{{ $attachment->original_name }}</strong>
                        <span>{{ number_format($attachment->size_bytes / 1024, 1) }} KB · {{ $attachment->mime_type }} · {{ $attachment->scan_status }}</span>
                    </div>
                    <a class="btn ghost" href="{{ route('tenant.modules.transactions.attachments.download', [$module, $section['key'], $record->id, $attachment->id]) }}"><i class="bi bi-download"></i> Download</a>
                </div>
            @empty
                <div class="empty-state"><i class="bi bi-paperclip"></i><strong>Belum ada attachment</strong><span>Upload dokumen pendukung saat transaksi masih draft.</span></div>
            @endforelse
        </div>
    </section>
    <section class="card spaced">
        <h2>Workflow transaksi</h2><p class="muted">Draft dikirim untuk ditinjau. Hanya tenant admin yang dapat menyetujui atau menolak.</p>
        <div class="process-grid">
            <div class="process-item ready"><span>1</span><strong>Draft</strong><small>Data dapat diedit pemilik atau admin.</small></div>
            <div class="process-item {{ in_array($record->status, ['submitted', 'approved', 'rejected']) ? 'ready' : 'pending' }}"><span>2</span><strong>Submitted</strong><small>Menunggu keputusan tenant admin.</small></div>
            <div class="process-item {{ in_array($record->status, ['approved', 'rejected']) ? 'ready' : 'pending' }}"><span>3</span><strong>Keputusan</strong><small>Approved atau rejected.</small></div>
        </div>
        <div class="action-row">
            @if($record->status === 'draft' && $canEdit)<form method="post" action="{{ route('tenant.modules.transactions.transition', [$module, $section['key'], $record->id, 'submit']) }}">@csrf<button class="btn primary" type="submit"><i class="bi bi-send"></i> Submit transaksi</button></form>@endif
            @if($record->status === 'submitted' && $tenantUser->isTenantAdmin())
                <form method="post" action="{{ route('tenant.modules.transactions.transition', [$module, $section['key'], $record->id, 'approve']) }}">@csrf<button class="btn primary" type="submit"><i class="bi bi-check-circle"></i> Approve</button></form>
                <form method="post" action="{{ route('tenant.modules.transactions.transition', [$module, $section['key'], $record->id, 'reject']) }}">@csrf<button class="btn danger" type="submit"><i class="bi bi-x-circle"></i> Reject</button></form>
            @endif
        </div>
    </section>
    <section class="security-note"><i class="bi bi-shield-lock"></i> Perubahan status divalidasi server-side dan dicatat pada audit Central tanpa menyalin payload transaksi.</section>
</main>
</body>
</html>
