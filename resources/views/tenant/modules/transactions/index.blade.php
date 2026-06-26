<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $section['title'] }} - {{ $module->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('tenant.partials.shell-styles')
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <h1>{{ $section['title'] }}</h1>
            <span>{{ $tenant->name }} / {{ $module->name }}</span>
        </div>
        <a class="btn" href="{{ route('tenant.modules.show', $module) }}"><i class="bi bi-arrow-left"></i> Kembali ke modul</a>
    </header>
    <main class="content">
        @if(session('success'))
            <div class="flash success"><i class="bi bi-check-circle"></i>{{ session('success') }}</div>
        @endif
        <section class="card spaced">
            <div class="hero">
                <div>
                    <div class="hero-title">
                        <span class="transaction-icon"><i class="bi {{ $section['icon'] ?? 'bi-table' }}"></i></span>
                        <div>
                            <h2>{{ $section['title'] }}</h2>
                            <p class="muted">{{ $section['description'] }}</p>
                        </div>
                    </div>
                </div>
                <span class="badge"><i class="bi bi-shield-lock"></i> Tenant scoped</span>
            </div>
            <div class="metric-grid">
                <div class="metric">
                    <span>Modul</span>
                    <strong>{{ $module->name }}</strong>
                </div>
                <div class="metric">
                    <span>Area</span>
                    <strong>{{ $section['key'] ?? 'main' }}</strong>
                </div>
                @foreach($section['metrics'] ?? [] as $metric)
                    <div class="metric">
                        <span>{{ $metric['label'] }}</span>
                        <strong>{{ $metric['value'] }}</strong>
                    </div>
                @endforeach
            </div>
            <div class="action-row">
                @foreach($section['actions'] ?? [] as $action)
                    <a class="btn primary" href="{{ route('tenant.modules.transactions.actions.show', [$module, $section['key'] ?? 'main', $action['key'] ?? str($action['label'] ?? 'action')->slug()]) }}"><i class="bi {{ $action['icon'] ?? 'bi-plus-circle' }}"></i>{{ $action['label'] }}</a>
                @endforeach
                <a class="btn ghost" href="{{ route('tenant.modules.show', $module) }}"><i class="bi bi-grid"></i> Lihat semua area</a>
            </div>
        </section>
        <section class="card spaced">
            <div class="hero">
                <div><h2>Daftar transaksi</h2><p class="muted">Data dibaca langsung dari database tenant-module yang terisolasi.</p></div>
                <span class="badge">{{ $records->total() }} transaksi</span>
            </div>
            <div class="transaction-status-strip" aria-label="Ringkasan status transaksi">
                @foreach([
                    'total' => ['label' => 'Total', 'icon' => 'bi-collection'],
                    'draft' => ['label' => 'Draft', 'icon' => 'bi-pencil-square'],
                    'submitted' => ['label' => 'Submitted', 'icon' => 'bi-send'],
                    'approved' => ['label' => 'Approved', 'icon' => 'bi-check-circle'],
                    'rejected' => ['label' => 'Rejected', 'icon' => 'bi-x-circle'],
                ] as $key => $item)
                    <div class="transaction-status-card">
                        <span><i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}</span>
                        <strong>{{ $statusSummary[$key] ?? 0 }}</strong>
                    </div>
                @endforeach
            </div>
            <form method="get" class="transaction-filter">
                <label><span>Pencarian</span><input name="q" value="{{ $filters['q'] }}" placeholder="Referensi atau isi transaksi"></label>
                <label><span>Status</span><select name="status">
                    <option value="">Semua status</option>
                    @foreach(['draft' => 'Draft', 'submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <div class="transaction-filter-actions"><button class="btn primary" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>@if(array_filter($filters))<a class="btn ghost" href="{{ route('tenant.modules.transactions.index', [$module, $section['key'] ?? 'main']) }}">Reset</a>@endif</div>
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Referensi</th>
                            @foreach($formFields as $field)
                                <th>{{ $field['label'] }}</th>
                            @endforeach
                            <th>Status</th>
                            <th>Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            <tr>
                                <td><a class="table-link" href="{{ route('tenant.modules.transactions.show', [$module, $section['key'] ?? 'main', $record->id]) }}"><strong>{{ $record->reference }}</strong></a></td>
                                @foreach($formFields as $field)
                                    <td>{{ data_get($record->payload, $field['key'], '-') }}</td>
                                @endforeach
                                @php($statusClass = match($record->status) {'approved' => 'status-approved', 'rejected' => 'status-rejected', 'submitted' => 'status-submitted', default => 'pending'})
                                <td><span class="badge {{ $statusClass }}">{{ $record->status }}</span></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($record->created_at)->timezone($tenant->timezone)->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($formFields) + 3 }}"><div class="empty-state"><i class="bi bi-inbox"></i><strong>{{ array_filter($filters) ? 'Transaksi tidak ditemukan' : ($section['empty'] ?? 'Belum ada transaksi.') }}</strong><span>{{ array_filter($filters) ? 'Ubah atau reset filter untuk melihat transaksi lainnya.' : 'Gunakan tombol aksi di atas untuk membuat transaksi pertama.' }}</span></div></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())
                <nav class="table-pagination" aria-label="Pagination transaksi">
                    @if($records->onFirstPage())<span class="btn" aria-disabled="true">Sebelumnya</span>@else<a class="btn" href="{{ $records->previousPageUrl() }}">Sebelumnya</a>@endif
                    <span>Halaman {{ $records->currentPage() }} dari {{ $records->lastPage() }}</span>
                    @if($records->hasMorePages())<a class="btn" href="{{ $records->nextPageUrl() }}">Berikutnya</a>@else<span class="btn" aria-disabled="true">Berikutnya</span>@endif
                </nav>
            @endif
        </section>
        <section class="card spaced">
            <h2>Alur kerja</h2>
            <div class="process-grid">
                <div class="process-item ready"><span>1</span><strong>Buka area</strong><small>Tenant dan modul sudah tervalidasi.</small></div>
                <div class="process-item ready"><span>2</span><strong>Pilih aksi</strong><small>Aksi mengikuti contract modul.</small></div>
                <div class="process-item ready"><span>3</span><strong>Kelola workflow</strong><small>Draft, submit, approve, dan reject sudah aktif.</small></div>
            </div>
        </section>
        <section class="security-note">
            <i class="bi bi-shield-lock"></i>
            Data transaksi halaman ini dikunci oleh tenant, modul aktif, expiry akses, serta database/storage assignment milik tenant-module.
        </section>
    </main>
</body>
</html>
