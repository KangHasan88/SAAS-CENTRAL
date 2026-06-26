<x-central.layouts.app title="Global Search">
    <div class="card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Global Search</h2>
                <p class="section-subtitle">Cari tenant, invoice, modul, payment, dan user tenant dari satu tempat.</p>
            </div>
            <span class="badge pending">Central Index</span>
        </div>
        <form method="get" action="{{ route('central.search.index') }}" class="filter-grid central-search-page-form">
            <label class="field">
                <span>Kata kunci</span>
                <input name="q" value="{{ $query }}" placeholder="Contoh: demo, INV-202606, DMS, email tenant">
            </label>
            <label class="field">
                <span>Scope</span>
                <select name="scope">
                    <option value="all" @selected($scope === 'all')>Semua data</option>
                    <option value="tenants" @selected($scope === 'tenants')>Tenant</option>
                    <option value="invoices" @selected($scope === 'invoices')>Invoice</option>
                    <option value="modules" @selected($scope === 'modules')>Modul</option>
                    <option value="payments" @selected($scope === 'payments')>Payment</option>
                    <option value="tenant_users" @selected($scope === 'tenant_users')>User tenant</option>
                </select>
            </label>
            <div class="actions">
                <button class="btn" type="submit"><i class="bi bi-search"></i> Cari</button>
                <a class="btn secondary" href="{{ route('central.search.index') }}">Reset</a>
            </div>
        </form>
        @if($query !== '' && ! $canSearch)
            <div class="form-note spaced"><i class="bi bi-info-circle"></i> Masukkan minimal 2 karakter supaya hasil pencarian lebih relevan.</div>
        @endif
    </div>

    @if($canSearch)
        @php($totalResults = array_sum($resultCounts))
        <div class="card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Hasil pencarian</h2>
                    <p class="section-subtitle">{{ $totalResults }} hasil teratas untuk "{{ $query }}".</p>
                </div>
                <span class="badge {{ $totalResults > 0 ? 'ready' : 'pending' }}">{{ $totalResults }} hasil</span>
            </div>

            <div class="stats-grid search-summary-grid">
                <a class="card stat-card" href="{{ route('central.search.index', ['q' => $query, 'scope' => 'tenants']) }}">
                    <div class="stat-header"><div class="stat-icon"><i class="bi bi-building"></i></div><span class="badge {{ $scope === 'tenants' ? 'active' : 'pending' }}">Tenant</span></div>
                    <div class="stat-value">{{ $resultCounts['tenants'] }}</div>
                    <div class="stat-label">Nama, slug, domain</div>
                </a>
                <a class="card stat-card" href="{{ route('central.search.index', ['q' => $query, 'scope' => 'invoices']) }}">
                    <div class="stat-header"><div class="stat-icon"><i class="bi bi-receipt"></i></div><span class="badge {{ $scope === 'invoices' ? 'active' : 'pending' }}">Invoice</span></div>
                    <div class="stat-value">{{ $resultCounts['invoices'] }}</div>
                    <div class="stat-label">Nomor invoice dan tenant</div>
                </a>
                <a class="card stat-card" href="{{ route('central.search.index', ['q' => $query, 'scope' => 'modules']) }}">
                    <div class="stat-header"><div class="stat-icon"><i class="bi bi-grid"></i></div><span class="badge {{ $scope === 'modules' ? 'active' : 'pending' }}">Modul</span></div>
                    <div class="stat-value">{{ $resultCounts['modules'] }}</div>
                    <div class="stat-label">Key, nama, deskripsi</div>
                </a>
                <a class="card stat-card" href="{{ route('central.search.index', ['q' => $query, 'scope' => 'payments']) }}">
                    <div class="stat-header"><div class="stat-icon"><i class="bi bi-cash-stack"></i></div><span class="badge {{ $scope === 'payments' ? 'active' : 'pending' }}">Payment</span></div>
                    <div class="stat-value">{{ $resultCounts['payments'] }}</div>
                    <div class="stat-label">Reference, method, invoice</div>
                </a>
                <a class="card stat-card" href="{{ route('central.search.index', ['q' => $query, 'scope' => 'tenant_users']) }}">
                    <div class="stat-header"><div class="stat-icon"><i class="bi bi-people"></i></div><span class="badge {{ $scope === 'tenant_users' ? 'active' : 'pending' }}">User</span></div>
                    <div class="stat-value">{{ $resultCounts['tenant_users'] }}</div>
                    <div class="stat-label">Nama dan email tenant</div>
                </a>
            </div>

            @if($scope !== 'all')
                <div class="form-note spaced">
                    <i class="bi bi-funnel"></i>
                    Scope aktif: <strong>{{ str_replace('_', ' ', $scope) }}</strong>. <a href="{{ route('central.search.index', ['q' => $query, 'scope' => 'all']) }}">Lihat semua scope</a>.
                </div>
            @endif

            @if($totalResults === 0)
                <div class="empty-state"><i class="bi bi-search"></i><strong>Tidak ada hasil</strong><span>Coba kata kunci lain atau ubah scope pencarian.</span></div>
            @endif

            @if($scope === 'all' || $scope === 'tenants')
                <div class="search-section">
                    <h3>Tenant</h3>
                    <div class="dms-table-wrap">
                        <table class="table">
                            <thead><tr><th>Tenant</th><th>Domain</th><th>Status</th><th>Billing</th><th class="action-col">Aksi</th></tr></thead>
                            <tbody>
                            @forelse($tenants as $tenant)
                                <tr>
                                    <td><strong>{{ $tenant->name }}</strong><div class="muted">{{ $tenant->slug }}</div></td>
                                    <td>{{ $tenant->domains->first()?->host ?? '-' }}</td>
                                    <td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td>
                                    <td>{{ strtoupper($tenant->segment ?? 'enterprise') }}</td>
                                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.show', $tenant) }}" title="Detail tenant" aria-label="Detail tenant {{ $tenant->name }}"><i class="bi bi-box-arrow-up-right"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-building"></i><strong>Tidak ada tenant</strong></div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($scope === 'all' || $scope === 'invoices')
                <div class="search-section">
                    <h3>Invoice</h3>
                    <div class="dms-table-wrap">
                        <table class="table">
                            <thead><tr><th>Nomor</th><th>Tenant</th><th>Status</th><th>Total</th><th>Outstanding</th><th class="action-col">Aksi</th></tr></thead>
                            <tbody>
                            @forelse($invoices as $invoice)
                                <tr>
                                    <td><strong>{{ $invoice->number }}</strong></td>
                                    <td>{{ $invoice->tenant?->name ?? '-' }}</td>
                                    <td><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></td>
                                    <td>{{ money_idr($invoice->total_cents) }}</td>
                                    <td>{{ money_idr($invoice->balanceCents()) }}</td>
                                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.billing.invoices.show', $invoice) }}" title="Detail invoice" aria-label="Detail invoice {{ $invoice->number }}"><i class="bi bi-receipt"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i><strong>Tidak ada invoice</strong></div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($scope === 'all' || $scope === 'modules')
                <div class="search-section">
                    <h3>Modul</h3>
                    <div class="dms-table-wrap">
                        <table class="table">
                            <thead><tr><th>Modul</th><th>Deployment</th><th>Availability</th><th>Default price</th><th class="action-col">Aksi</th></tr></thead>
                            <tbody>
                            @forelse($modules as $module)
                                <tr>
                                    <td><strong>{{ $module->name }}</strong><div class="muted">{{ $module->key }}</div></td>
                                    <td><span class="badge {{ $module->isRemote() ? 'pending' : 'ready' }}">{{ $module->deployment_mode }}</span></td>
                                    <td><span class="badge {{ $module->is_available ? 'ready' : 'missing' }}">{{ $module->is_available ? 'Available' : 'Disabled' }}</span></td>
                                    <td>{{ $module->formattedDefaultPrice() }}</td>
                                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.modules.edit', $module) }}" title="Edit modul" aria-label="Edit modul {{ $module->name }}"><i class="bi bi-pencil-square"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-grid"></i><strong>Tidak ada modul</strong></div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($scope === 'all' || $scope === 'payments')
                <div class="search-section">
                    <h3>Payment</h3>
                    <div class="dms-table-wrap">
                        <table class="table">
                            <thead><tr><th>Reference</th><th>Tenant</th><th>Invoice</th><th>Status</th><th>Amount</th></tr></thead>
                            <tbody>
                            @forelse($payments as $payment)
                                <tr>
                                    <td><strong>{{ $payment->reference }}</strong><div class="muted">{{ $payment->method }}</div></td>
                                    <td>{{ $payment->tenant?->name ?? '-' }}</td>
                                    <td>{{ $payment->invoice?->number ?? '-' }}</td>
                                    <td><span class="badge {{ $payment->status === 'confirmed' ? 'ready' : 'pending' }}">{{ $payment->status }}</span></td>
                                    <td>{{ money_idr($payment->amount_cents) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-cash-stack"></i><strong>Tidak ada payment</strong></div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($scope === 'all' || $scope === 'tenant_users')
                <div class="search-section">
                    <h3>User tenant</h3>
                    <div class="dms-table-wrap">
                        <table class="table">
                            <thead><tr><th>User</th><th>Tenant</th><th>Role</th><th>Status</th><th class="action-col">Aksi</th></tr></thead>
                            <tbody>
                            @forelse($tenantUsers as $tenantUser)
                                <tr>
                                    <td><strong>{{ $tenantUser->name }}</strong><div class="muted">{{ $tenantUser->email }}</div></td>
                                    <td>{{ $tenantUser->tenant?->name ?? '-' }}</td>
                                    <td>{{ str_replace('_', ' ', $tenantUser->role()) }}</td>
                                    <td><span class="badge {{ $tenantUser->status === 'active' ? 'ready' : 'pending' }}">{{ $tenantUser->status }}</span></td>
                                    <td><a class="dms-btn dms-btn-outline dms-btn-sm" href="{{ route('central.tenants.users.index', $tenantUser->tenant) }}" title="Kelola user tenant" aria-label="Kelola user tenant {{ $tenantUser->name }}"><i class="bi bi-people"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-people"></i><strong>Tidak ada user tenant</strong></div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    @endif
</x-central.layouts.app>
