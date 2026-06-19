<x-central.layouts.app :title="$tenant->name">
    @php($domainVerified = $tenant->domains->contains(fn ($domain) => $domain->verified_at !== null))
    @php($assignedModulesReady = $tenant->moduleAssignments->every(fn ($assignment) => $assignment->is_enabled && (bool) $assignment->databaseConnection?->provisioned_at && (bool) $assignment->storage?->isReady()))
    @php($tenantReadyForActivation = $domainVerified && $assignedModulesReady)
    @php($moduleBlockers = $tenant->moduleAssignments->filter(fn ($assignment) => ! $assignment->is_enabled || ! $assignment->databaseConnection?->provisioned_at || ! $assignment->storage?->isReady()))
    <x-slot:topAction><div class="actions"><a class="btn secondary" href="{{ route('central.tenants.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a><a class="btn" href="{{ route('central.tenants.edit', $tenant) }}"><i class="bi bi-pencil-square"></i> Edit tenant</a></div></x-slot:topAction>
    <div class="grid">
        <div class="card metric"><span class="muted">Status</span><strong class="metric-value"><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></strong></div>
        <div class="card metric"><span class="muted">Slug</span><strong class="metric-value">{{ $tenant->slug }}</strong></div>
        <div class="card metric"><span class="muted">Zona waktu</span><strong class="metric-value">{{ $tenant->timezone }}</strong></div>
        <div class="card metric"><span class="muted">Domain</span><strong class="metric-value">{{ $tenant->domains->first()?->host ?? 'Belum ada' }}</strong></div>
    </div>

    <div class="card" style="margin-top:20px">
        <h2>Lifecycle tenant</h2>
        <div class="setup-flow">
            <div class="setup-step {{ $domainVerified ? 'ready' : 'current' }}">
                <span class="setup-step-number">{!! $domainVerified ? '<i class="bi bi-check2"></i>' : '1' !!}</span>
                <div><strong>Verifikasi domain</strong><span>{{ $domainVerified ? 'Domain tenant sudah terverifikasi.' : 'Wajib selesai sebelum provisioning modul.' }}</span></div>
            </div>
            <div class="setup-step {{ $assignedModulesReady ? 'ready' : ($domainVerified ? 'current' : '') }}">
                <span class="setup-step-number">{!! $assignedModulesReady ? '<i class="bi bi-check2"></i>' : '2' !!}</span>
                <div><strong>Siapkan modul</strong><span>{{ $assignedModulesReady ? 'Seluruh modul assignment siap dan aktif.' : 'Provision database/storage lalu aktifkan modul.' }}</span></div>
            </div>
            <div class="setup-step {{ $tenant->status === 'active' ? 'ready' : ($tenantReadyForActivation ? 'current' : '') }}">
                <span class="setup-step-number">{!! $tenant->status === 'active' ? '<i class="bi bi-check2"></i>' : '3' !!}</span>
                <div><strong>Aktivasi tenant</strong><span>{{ $tenant->status === 'active' ? 'Tenant aktif dan siap digunakan.' : 'Langkah terakhir setelah domain dan modul siap.' }}</span></div>
            </div>
        </div>
        <div class="actions" style="margin-bottom:16px">
            <form method="post" action="{{ route('central.tenants.status.update', $tenant) }}" onsubmit="return confirm('Aktifkan tenant ini?')">
                @csrf
                @method('put')
                <input type="hidden" name="status" value="active">
                <button class="btn" type="submit" @disabled($tenant->status === 'active' || ! $tenantReadyForActivation) title="{{ ! $tenantReadyForActivation ? 'Selesaikan verifikasi domain dan kesiapan seluruh modul terlebih dahulu.' : 'Aktifkan tenant' }}"><i class="bi bi-check-circle"></i> Aktifkan tenant</button>
            </form>
            <form method="post" action="{{ route('central.tenants.status.update', $tenant) }}" onsubmit="return confirm('Suspend tenant ini? Akses tenant akan dihentikan.')">
                @csrf
                @method('put')
                <input type="hidden" name="status" value="suspended">
                <button class="btn danger" type="submit" @disabled($tenant->status === 'suspended')><i class="bi bi-pause-circle"></i> Suspend</button>
            </form>
        </div>
        @if($tenant->status !== 'active' && ! $tenantReadyForActivation)
            <div class="form-note" style="margin-bottom:16px">
                <div class="activation-blockers">
                    <div class="activation-blockers-head"><i class="bi bi-info-circle"></i> Yang harus diselesaikan sebelum mengaktifkan tenant</div>
                    @if(! $domainVerified)
                        <div class="blocker-item"><strong>Domain tenant</strong>Domain utama belum terverifikasi.</div>
                    @endif
                    @if($moduleBlockers->isNotEmpty())
                        <div class="blocker-list">
                            @foreach($moduleBlockers as $blocker)
                                @php($reasons = collect([! $blocker->databaseConnection?->provisioned_at ? 'database belum siap' : null, ! $blocker->storage?->isReady() ? 'storage belum siap' : null, ! $blocker->is_enabled ? 'modul belum aktif' : null])->filter()->implode(', '))
                                <div class="blocker-item"><strong>{{ $blocker->module->name }}</strong>{{ ucfirst($reasons) }}.</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif
        <table class="table">
            <thead><tr><th>Domain</th><th>Primary</th><th>Verification</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($tenant->domains as $domain)
                <tr>
                    <td>{{ $domain->host }}</td>
                    <td>{{ $domain->is_primary ? 'Ya' : 'Tidak' }}</td>
                    <td><span class="badge {{ $domain->verified_at ? 'ready' : 'missing' }}">{{ $domain->verified_at ? 'verified' : 'unverified' }}</span></td>
                    <td>
                        @if(! $domain->verified_at)
                            <form method="post" action="{{ route('central.tenants.domains.verify', [$tenant, $domain]) }}">
                                @csrf
                                @method('put')
                                <button class="btn secondary" type="submit">Verify domain</button>
                            </form>
                        @else
                            <span class="muted">{{ $domain->verified_at->timezone($tenant->timezone)->format('d M Y H:i') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Belum ada domain.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @php($assignments = $tenant->moduleAssignments->keyBy('module_id'))
    <div class="card" style="margin-top:20px">
        <div class="section-header">
            <div>
                <h2 class="section-title">Modul tenant</h2>
                <p class="section-subtitle">Database, storage, provisioning, akses, dan settings dikelola terpisah untuk setiap modul.</p>
            </div>
            <span class="badge pending">{{ $modules->count() }} modul tersedia</span>
        </div>
        @if(! $domainVerified)
            <div class="form-note" style="margin-bottom:.85rem"><i class="bi bi-shield-lock"></i> Verifikasi domain tenant terlebih dahulu. Provisioning dan aktivasi modul dikunci sampai domain terverifikasi.</div>
        @endif
        <div class="module-grid">
        @foreach($modules as $module)
            @php($assignment = $assignments->get($module->id))
            @php($databaseReady = (bool) $assignment?->databaseConnection?->provisioned_at)
            @php($storageReady = (bool) $assignment?->storage?->isReady())
            @php($latestOperation = $assignment?->provisioningOperations?->first())
            <article class="module-card">
                <div class="module-card-head">
                    <div class="module-card-title">
                        <span class="module-card-icon"><i class="bi bi-grid"></i></span>
                        <div><strong>{{ $module->name }}</strong><div class="module-card-key">{{ $module->key }}</div></div>
                    </div>
                    <span class="badge {{ $assignment?->is_enabled ? 'active' : 'pending' }}">{{ $assignment?->is_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="module-readiness">
                    <div class="module-readiness-item"><span class="module-readiness-label">Database</span><span class="badge {{ $databaseReady ? 'ready' : 'missing' }}">{{ $databaseReady ? 'Siap' : 'Belum siap' }}</span></div>
                    <div class="module-readiness-item"><span class="module-readiness-label">Storage</span><span class="badge {{ $storageReady ? 'ready' : 'missing' }}">{{ $storageReady ? 'Siap' : 'Belum siap' }}</span></div>
                    <div class="module-readiness-item">
                        <span class="module-readiness-label">Provisioning</span>
                        @if($latestOperation)
                            <span class="badge {{ $latestOperation->status === 'succeeded' ? 'ready' : ($latestOperation->status === 'failed' ? 'missing' : 'pending') }}">{{ $latestOperation->status }}</span>
                            <span class="module-readiness-meta">{{ $latestOperation->started_at?->timezone($tenant->timezone)->format('d M Y H:i') }}</span>
                        @else
                            <span class="muted">Belum ada</span>
                        @endif
                    </div>
                </div>
                <div class="module-card-actions">
                    @if($assignment?->is_enabled)
                        <form method="post" action="{{ route('central.tenants.modules.update', [$tenant, $module]) }}" onsubmit="return confirm('Nonaktifkan modul {{ $module->name }} untuk tenant ini?')">@csrf @method('put')<input type="hidden" name="enabled" value="0"><button class="btn danger" type="submit"><i class="bi bi-pause-circle"></i> Nonaktifkan</button></form>
                    @else
                        @if(!$databaseReady || !$storageReady)
                            <form method="post" action="{{ route('central.tenants.modules.provision', [$tenant, $module]) }}" onsubmit="return confirm('Mulai provisioning database dan storage untuk modul {{ $module->name }}?')">@csrf<button class="btn secondary" type="submit" @disabled(! $domainVerified)><i class="bi bi-database-gear"></i> Provisioning</button></form>
                        @endif
                        <form method="post" action="{{ route('central.tenants.modules.update', [$tenant, $module]) }}">@csrf @method('put')<input type="hidden" name="enabled" value="1"><button class="btn" type="submit" @disabled(! $domainVerified || !$databaseReady || !$storageReady)><i class="bi bi-play-circle"></i> Aktifkan</button></form>
                    @endif
                </div>
                <details class="module-settings" @if($errors->any() && old('_module_id') == $module->id) open @endif>
                    <summary><i class="bi bi-sliders"></i> Pengaturan modul</summary>
                    <form method="post" action="{{ route('central.tenants.modules.settings', [$tenant, $module]) }}" class="form-grid module-settings-form">
                        @csrf
                        @method('put')
                        <input type="hidden" name="_module_id" value="{{ $module->id }}">
                        <label class="field full">
                            <span>Expiry akses</span>
                            <input name="expires_at" type="datetime-local" value="{{ old('_module_id') == $module->id ? old('expires_at') : $assignment?->expires_at?->timezone($tenant->timezone)->format('Y-m-d\TH:i') }}">
                        </label>
                        <label class="field full">
                            <span>Settings JSON</span>
                            <textarea name="settings_json" rows="4">{{ old('_module_id') == $module->id ? old('settings_json') : json_encode($assignment?->settings ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                            <small class="muted">Isi JSON object, misalnya {"max_users": 25}. Settings ini scoped khusus tenant dan modul ini.</small>
                        </label>
                        <div class="form-actions"><button class="btn" type="submit"><i class="bi bi-check-circle"></i> Simpan pengaturan</button></div>
                    </form>
                </details>
            </article>
        @endforeach
        @if($modules->isEmpty())
            <div class="empty-state module-empty"><i class="bi bi-grid"></i><strong>Belum ada modul tersedia</strong><span>Tambahkan modul melalui registry Central.</span></div>
        @endif
        </div>
    </div>
</x-central.layouts.app>
