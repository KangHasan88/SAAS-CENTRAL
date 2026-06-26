<x-central.layouts.app title="Accounting / GL Central">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-diagram-3"></i></div><span class="badge">COA</span></div>
            <div class="stat-value">{{ $accountCount }}</div>
            <div class="stat-label">Chart of account Central</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-journal-text"></i></div><span class="badge">Journal</span></div>
            <div class="stat-value">{{ $journalCount }}</div>
            <div class="stat-label">Journal entry dibuat</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-check2-square"></i></div><span class="badge active">Posted</span></div>
            <div class="stat-value">{{ $postedJournalCount }}</div>
            <div class="stat-label">Journal entry posted</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-exclamation-diamond"></i></div><span class="badge {{ $unbalancedJournalCount > 0 ? 'missing' : 'ready' }}">{{ $unbalancedJournalCount > 0 ? 'Butuh cek' : 'Ready' }}</span></div>
            <div class="stat-value">{{ $unbalancedJournalCount }}</div>
            <div class="stat-label">Journal tidak balance</div>
        </div>
        <div class="card stat-card">
            <div class="stat-header"><div class="stat-icon"><i class="bi bi-scale"></i></div><span class="badge {{ $debitTotal === $creditTotal ? 'ready' : 'missing' }}">Balance</span></div>
            <div class="stat-value metric-value">{{ money_idr(abs($debitTotal - $creditTotal)) }}</div>
            <div class="stat-label">Selisih debit dan kredit</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Chart of account</h2>
                <div class="muted">COA Central untuk billing platform, kas, piutang, revenue, tax, dan adjustment. Filter dipakai saat akun bertambah.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.accounting.accounts.export', array_filter([
                'account_q' => $filters['account_q'] ?? '',
                'account_type' => $filters['account_type'] ?? '',
            ])) }}"><i class="bi bi-download"></i> Export CSV</a>
        </div>
        <form method="get" action="{{ route('central.accounting.index') }}" class="filter-grid accounting-filter accounting-filter-account section-gap-sm">
            <input type="hidden" name="journal_q" value="{{ $filters['journal_q'] ?? '' }}">
            <input type="hidden" name="journal_status" value="{{ $filters['journal_status'] ?? '' }}">
            <input type="hidden" name="journal_source" value="{{ $filters['journal_source'] ?? '' }}">
            <input type="hidden" name="journals_per_page" value="{{ $filters['journals_per_page'] ?? 10 }}">
            <label class="field">Cari akun
                <input type="text" name="account_q" value="{{ $filters['account_q'] ?? '' }}" placeholder="Kode atau nama akun">
            </label>
            <label class="field">Tipe akun
                <select name="account_type">
                    <option value="">Semua tipe</option>
                    @foreach($accountTypes as $type)
                        <option value="{{ $type }}" @selected(($filters['account_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Tampil
                <select name="accounts_per_page">
                    @foreach([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['accounts_per_page'] ?? 10) === $size)>{{ $size }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.accounting.index') }}">Reset</a>
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $accountTotal }} akun ditemukan</span>
            <span>Halaman {{ $accounts->currentPage() }} dari {{ $accounts->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Kode</th><th>Akun</th><th>Tipe</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($accounts as $account)
                    <tr>
                        <td><strong>{{ $account->code }}</strong></td>
                        <td>{{ $account->name }}</td>
                        <td>{{ $account->type }}</td>
                        <td><span class="badge {{ $account->is_active ? 'active' : 'suspended' }}">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty-state"><i class="bi bi-diagram-3"></i><strong>Belum ada COA</strong><span>COA Central perlu disiapkan sebelum jurnal otomatis dijalankan.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $accounts->links() }}</div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2>General ledger journal</h2>
                <div class="muted">Draft dan posting jurnal Central. Semua jurnal harus balance sebelum masuk reporting GL.</div>
            </div>
            <a class="btn secondary" href="{{ route('central.accounting.journals.export', array_filter([
                'journal_q' => $filters['journal_q'] ?? '',
                'journal_status' => $filters['journal_status'] ?? '',
                'journal_source' => $filters['journal_source'] ?? '',
            ])) }}"><i class="bi bi-download"></i> Export CSV</a>
        </div>
        <form method="get" action="{{ route('central.accounting.index') }}" class="filter-grid accounting-filter accounting-filter-journal section-gap-sm">
            <input type="hidden" name="account_q" value="{{ $filters['account_q'] ?? '' }}">
            <input type="hidden" name="account_type" value="{{ $filters['account_type'] ?? '' }}">
            <input type="hidden" name="accounts_per_page" value="{{ $filters['accounts_per_page'] ?? 10 }}">
            <label class="field">Cari jurnal
                <input type="text" name="journal_q" value="{{ $filters['journal_q'] ?? '' }}" placeholder="Nomor atau memo jurnal">
            </label>
            <label class="field">Status jurnal
                <select name="journal_status">
                    <option value="">Semua status</option>
                    @foreach(['draft', 'posted', 'void'] as $status)
                        <option value="{{ $status }}" @selected(($filters['journal_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Source
                <select name="journal_source">
                    <option value="">Semua source</option>
                    @foreach($journalSources as $source)
                        <option value="{{ $source }}" @selected(($filters['journal_source'] ?? '') === $source)>{{ $source }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Tampil
                <select name="journals_per_page">
                    @foreach([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['journals_per_page'] ?? 10) === $size)>{{ $size }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="dms-btn" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a class="dms-btn dms-btn-outline" href="{{ route('central.accounting.index') }}">Reset</a>
            </div>
        </form>
        <div class="table-meta">
            <span>{{ $journalTotal }} jurnal ditemukan</span>
            <span>Halaman {{ $journals->currentPage() }} dari {{ $journals->lastPage() }}</span>
        </div>
        <div class="dms-table-wrap section-gap-sm">
            <table class="table">
                <thead><tr><th>Nomor</th><th>Tanggal</th><th>Source</th><th>Status</th><th>Debit</th><th>Kredit</th><th>Balance</th></tr></thead>
                <tbody>
                @forelse($journals as $journal)
                    <tr>
                        <td><strong>{{ $journal->number }}</strong><div class="muted">{{ $journal->memo }}</div></td>
                        <td>{{ $journal->posted_on?->format('d M Y') ?? '-' }}</td>
                        <td>{{ $journal->source }}</td>
                        <td><span class="badge {{ $journal->status === 'posted' ? 'active' : 'pending' }}">{{ $journal->status }}</span></td>
                        <td>{{ money_idr($journal->debitCents()) }}</td>
                        <td>{{ money_idr($journal->creditCents()) }}</td>
                        <td><span class="badge {{ $journal->isBalanced() ? 'ready' : 'missing' }}">{{ $journal->isBalanced() ? 'Balance' : 'Selisih' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-journal-text"></i><strong>Belum ada journal entry</strong><span>Jurnal manual/otomatis akan tampil di GL Central.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $journals->links() }}</div>
    </div>
</x-central.layouts.app>
