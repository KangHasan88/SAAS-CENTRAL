<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $module->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('tenant.partials.shell-styles')
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <h1>{{ $module->name }}</h1>
            <span>{{ $tenant->name }} / {{ $module->key }}</span>
        </div>
        <a class="btn" href="{{ route('tenant.dashboard') }}"><i class="bi bi-arrow-left"></i> Dashboard</a>
    </header>
    <main class="content">
        <section class="card spaced">
            @php($moduleReady = (bool) $assignment->databaseConnection?->provisioned_at && (bool) $assignment->storage?->isReady())
            <div class="dashboard-hero">
                <div>
                    <span class="badge {{ $moduleReady ? '' : 'warning' }}">{{ $moduleReady ? 'Modul aktif' : 'Menunggu kesiapan resource' }}</span>
                    <h2>{{ $module->name }}</h2>
                    <p class="muted">{{ $definition->description() }}</p>
                </div>
                <div class="hero-actions">
                    <span class="badge pending"><i class="bi bi-person-badge"></i>{{ $tenantUser->name }} / {{ str($tenantUser->role())->replace('_', ' ')->title() }}</span>
                    <span class="badge pending"><i class="bi bi-hdd-network"></i>{{ str($module->deployment_mode ?? 'embedded')->title() }}</span>
                </div>
            </div>
            <div class="meta-grid">
                <div class="meta"><span>Database</span><strong>{{ $assignment->databaseConnection?->provisioned_at ? 'Siap' : 'Belum siap' }}</strong></div>
                <div class="meta"><span>Storage</span><strong>{{ $assignment->storage?->isReady() ? 'Siap' : 'Belum siap' }}</strong></div>
                <div class="meta"><span>Area transaksi</span><strong>{{ count($transactionSections) }}</strong></div>
                <div class="meta"><span>Expiry</span><strong>{{ $assignment->expires_at ? $assignment->expires_at->timezone($tenant->timezone)->format('d M Y H:i') : 'Tanpa batas' }}</strong></div>
            </div>
        </section>
        <section class="card spaced">
            <h2>Navigasi modul</h2>
            <p class="muted">Menu awal dari contract modul. Implementasi transaksi spesifik akan dipasang per modul.</p>
            <div class="nav-grid">
                @foreach($definition->navigation() as $item)
                    <div class="nav-item"><i class="bi {{ $item['icon'] ?? 'bi-grid' }}"></i>{{ $item['label'] }}</div>
                @endforeach
            </div>
        </section>
        <section class="card spaced">
            <h2>Contract modul</h2>
            <p class="muted">Metadata ini menjadi pegangan integrasi UI, permission, workflow, nomor dokumen, dan report saat modul bertambah.</p>
            <div class="meta-grid">
                <div class="meta"><span>Numbering</span><strong>{{ $definition->numbering()['pattern'] ?? '-' }}</strong></div>
                <div class="meta"><span>Permission</span><strong>{{ count($definition->permissions()) }} rule</strong></div>
                <div class="meta"><span>Workflow</span><strong>{{ count($definition->workflowStates()) }} status</strong></div>
                <div class="meta"><span>Report</span><strong>{{ count($definition->reports()) }} item</strong></div>
            </div>
            <div class="contract-grid">
                <div class="contract-card">
                    <h3>Permission contract</h3>
                    @foreach($definition->permissions() as $permission)
                        <p><strong>{{ $permission['label'] }}</strong><span>{{ implode(', ', $permission['roles'] ?? []) }}</span></p>
                    @endforeach
                </div>
                <div class="contract-card">
                    <h3>Workflow status</h3>
                    @foreach($definition->workflowStates() as $state)
                        <p><strong>{{ $state['label'] }}</strong><span>{{ $state['description'] ?? $state['key'] }}</span></p>
                    @endforeach
                </div>
                <div class="contract-card">
                    <h3>Report contract</h3>
                    @foreach($definition->reports() as $report)
                        <p><strong>{{ $report['label'] }}</strong><span>{{ $report['description'] ?? $report['key'] }}</span></p>
                    @endforeach
                </div>
            </div>
        </section>
        <section class="card spaced">
            <h2>Transaksi modul</h2>
            <p class="muted">Setiap kotak adalah area transaksi terpisah, supaya flow modul tetap rapi saat fitur bertambah.</p>
            <div class="transaction-grid">
                @foreach($transactionSections as $section)
                    <article class="transaction-card">
                        <div class="transaction-card-body">
                            <div class="transaction-card-head">
                                <div class="transaction-title">
                                    <span class="transaction-icon"><i class="bi {{ $section['icon'] ?? 'bi-table' }}"></i></span>
                                    <div>
                                        <h3>{{ $section['title'] }}</h3>
                                        <div class="muted">{{ $section['description'] }}</div>
                                    </div>
                                </div>
                                <span class="badge">Ready</span>
                            </div>
                            <div class="metric-grid">
                                <div class="metric">
                                    <span>Key area</span>
                                    <strong>{{ $section['key'] ?? 'main' }}</strong>
                                </div>
                                @foreach($section['metrics'] ?? [] as $metric)
                                    <div class="metric">
                                        <span>{{ $metric['label'] }}</span>
                                        <strong>{{ $metric['value'] }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="transaction-actions">
                            <div class="action-row">
                                @foreach($section['actions'] ?? [] as $action)
                                    <a class="btn primary" href="{{ route('tenant.modules.transactions.actions.show', [$module, $section['key'] ?? 'main', $action['key'] ?? str($action['label'] ?? 'action')->slug()]) }}"><i class="bi {{ $action['icon'] ?? 'bi-plus-circle' }}"></i>{{ $action['label'] }}</a>
                                @endforeach
                                <a class="btn ghost" href="{{ route('tenant.modules.transactions.index', [$module, $section['key'] ?? 'main']) }}"><i class="bi bi-table"></i> Lihat daftar</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        <section class="card">
            <h2>Settings efektif</h2>
            <p class="muted">Gabungan default settings dari module contract dan override tenant-module.</p>
            <pre class="settings-code">{{ json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </section>
    </main>
</body>
</html>
