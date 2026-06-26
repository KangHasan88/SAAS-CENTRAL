<x-central.layouts.app :title="$tenant->name">
    @php($domainVerified = $tenant->domains->contains(fn ($domain) => $domain->verified_at !== null))
    @php($enabledModules = $tenant->moduleAssignments->where('is_enabled', true))
    @php($assignedModulesReady = $enabledModules->isNotEmpty() && $enabledModules->every(fn ($assignment) => (bool) $assignment->databaseConnection?->provisioned_at && (bool) $assignment->storage?->isReady()))
    @php($tenantReadyForActivation = $domainVerified && $assignedModulesReady)
    @php($moduleBlockers = $enabledModules->filter(fn ($assignment) => ! $assignment->databaseConnection?->provisioned_at || ! $assignment->storage?->isReady()))
    @php($activationHint = ! $domainVerified ? 'Verifikasi domain tenant terlebih dahulu.' : ($enabledModules->isEmpty() ? 'Aktifkan minimal satu modul terlebih dahulu.' : ($moduleBlockers->isNotEmpty() ? 'Selesaikan provisioning modul yang aktif.' : 'Aktifkan tenant')))
    @php($primaryDomain = $tenant->domains->firstWhere('is_primary', true) ?? $tenant->domains->first())
    @php($tenantPortalUrl = $primaryDomain ? request()->getScheme().'://'.$primaryDomain->host.'/tenant/login' : null)
    @php($activeTenantUsers = $tenant->users->where('status', 'active'))
    @php($credentialReadyTenantUsers = $activeTenantUsers->filter(fn ($tenantUser) => $tenantUser->password_set_at !== null))
    @php($tenantUsersReady = $credentialReadyTenantUsers->isNotEmpty())
    @php($tenantPortalReady = $tenant->status === 'active' && $primaryDomain?->verified_at && $assignedModulesReady && $tenantUsersReady)
    @php($portalHint = ! $primaryDomain?->verified_at ? 'Verifikasi domain tenant terlebih dahulu.' : (! $assignedModulesReady ? 'Siapkan minimal satu modul aktif dengan database dan storage siap.' : (! $tenantUsersReady ? 'Aktifkan minimal satu user tenant dengan password siap.' : ($tenant->status !== 'active' ? 'Aktifkan tenant.' : 'Buka portal tenant'))))
    @php($baseDomain = config('tenancy.base_domain'))
    @php($usesDefaultBaseDomain = $baseDomain && $primaryDomain && str_ends_with($primaryDomain->host, '.'.trim($baseDomain, '.')))
    @php($taxTreatmentLabels = ['standard' => 'Kena pajak standar', 'non_pkp' => 'Customer non-PKP', 'non_taxable' => 'Tidak kena pajak', 'exempt' => 'Dibebaskan pajak'])
    <x-slot:topAction>
        <div class="tenant-action-bar">
            <div class="tenant-action-context">
                <span class="tenant-action-icon"><i class="bi bi-building"></i></span>
                <div>
                    <strong>{{ $tenant->name }}</strong>
                    <span>{{ $primaryDomain?->host ?? $tenant->slug }} · {{ $tenant->status }}</span>
                </div>
            </div>
            <div class="actions">
                <a class="btn secondary" href="{{ route('central.tenants.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a>
                <a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}"><i class="bi bi-people"></i> User tenant</a>
                @if($tenantPortalReady && $tenantPortalUrl)
                    <a class="btn secondary" href="{{ $tenantPortalUrl }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka portal tenant</a>
                @endif
                <a class="btn" href="{{ route('central.tenants.edit', $tenant) }}"><i class="bi bi-pencil-square"></i> Edit tenant</a>
            </div>
        </div>
    </x-slot:topAction>
    <div class="grid tenant-summary-grid">
        <div class="card metric"><span class="muted">Status</span><strong class="metric-value"><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></strong></div>
        <div class="card metric"><span class="muted">Slug</span><strong class="metric-value">{{ $tenant->slug }}</strong></div>
        <div class="card metric"><span class="muted">Billing</span><strong class="metric-value">{{ strtoupper($tenant->segment ?? 'enterprise') }}</strong><span class="muted">{{ str_replace('_', ' ', $tenant->billing_profile ?? 'enterprise_standard') }}</span></div>
        <div class="card metric"><span class="muted">Profil pajak</span><strong class="metric-value">{{ $tenant->customer_type === 'individual' ? 'Perorangan' : 'Perusahaan' }}</strong><span class="muted">{{ $taxTreatmentLabels[$tenant->tax_treatment ?? 'standard'] ?? 'Kena pajak standar' }}</span></div>
        <div class="card metric"><span class="muted">Domain</span><strong class="metric-value">{{ $tenant->domains->first()?->host ?? 'Belum ada' }}</strong></div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2 class="section-title">Akses tenant</h2>
                <p class="section-subtitle">Tenant masuk dari domain tenant yang sudah verified. Setelah login, dashboard hanya menampilkan modul yang aktif dan belum expired.</p>
            </div>
            <span class="badge {{ $tenantPortalReady ? 'ready' : 'pending' }}">{{ $tenantPortalReady ? 'Siap diakses' : 'Belum siap' }}</span>
        </div>
        <div class="module-readiness">
            <div class="module-readiness-item"><span class="module-readiness-label">Portal URL</span><strong>{{ $tenantPortalUrl ?? 'Belum ada domain' }}</strong></div>
            <div class="module-readiness-item"><span class="module-readiness-label">Tenant</span><span class="badge {{ $tenant->status === 'active' ? 'ready' : 'pending' }}">{{ $tenant->status }}</span></div>
            <div class="module-readiness-item"><span class="module-readiness-label">Modul aktif</span><strong>{{ $enabledModules->count() }}</strong></div>
            <div class="module-readiness-item"><span class="module-readiness-label">User aktif</span><strong>{{ $activeTenantUsers->count() }}</strong></div>
        </div>
        <div class="portal-readiness-grid">
            <div class="portal-readiness-card {{ $primaryDomain ? 'ready' : 'pending' }}">
                <span class="portal-readiness-icon"><i class="bi {{ $primaryDomain ? 'bi-globe-asia-australia' : 'bi-globe' }}"></i></span>
                <div><strong>Domain portal</strong><span>{{ $primaryDomain?->host ?? 'Belum ada domain tenant.' }}</span></div>
            </div>
            <div class="portal-readiness-card {{ $primaryDomain?->verified_at ? 'ready' : 'pending' }}">
                <span class="portal-readiness-icon"><i class="bi {{ $primaryDomain?->verified_at ? 'bi-shield-check' : 'bi-shield-exclamation' }}"></i></span>
                <div><strong>Verifikasi domain</strong><span>{{ $primaryDomain?->verified_at ? 'Domain sudah verified.' : 'Verify domain sebelum provisioning dan aktivasi.' }}</span></div>
            </div>
            <div class="portal-readiness-card {{ $assignedModulesReady ? 'ready' : 'pending' }}">
                <span class="portal-readiness-icon"><i class="bi {{ $assignedModulesReady ? 'bi-boxes' : 'bi-boxes' }}"></i></span>
                <div><strong>Modul tenant</strong><span>{{ $assignedModulesReady ? $enabledModules->count().' modul aktif siap digunakan.' : 'Aktifkan minimal satu modul dengan database dan storage siap.' }}</span></div>
            </div>
            <div class="portal-readiness-card {{ $tenantUsersReady ? 'ready' : 'pending' }}">
                <span class="portal-readiness-icon"><i class="bi {{ $tenantUsersReady ? 'bi-person-check-fill' : 'bi-person-plus' }}"></i></span>
                <div><strong>User tenant</strong><span>{{ $tenantUsersReady ? $credentialReadyTenantUsers->count().' user aktif punya password siap.' : 'Buat atau aktifkan user tenant dengan password sementara.' }}</span></div>
            </div>
            <div class="portal-readiness-card {{ $tenant->status === 'active' ? 'ready' : 'pending' }}">
                <span class="portal-readiness-icon"><i class="bi {{ $tenant->status === 'active' ? 'bi-unlock-fill' : 'bi-lock-fill' }}"></i></span>
                <div><strong>Status tenant</strong><span>{{ $tenant->status === 'active' ? 'Tenant aktif.' : 'Aktifkan tenant setelah domain dan modul siap.' }}</span></div>
            </div>
        </div>
        <div class="form-note spaced">
            <i class="bi bi-info-circle"></i>
            @if($usesDefaultBaseDomain)
                Domain ini mengikuti wildcard <strong>*.{{ trim($baseDomain, '.') }}</strong>. Pastikan DNS wildcard diarahkan ke IP server sebelum portal tenant dibuka publik.
            @else
                Jika masih memakai IP/server tanpa DNS publik, domain tenant harus diarahkan ke IP server lewat DNS atau hosts file. Aplikasi tenant membaca tenant dari header host, bukan dari slug di URL.
            @endif
        </div>
        <div class="actions form-note-actions">
            @if($tenantPortalReady && $tenantPortalUrl)
                <a class="btn" href="{{ $tenantPortalUrl }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka portal tenant</a>
            @else
                <button class="btn secondary" type="button" disabled title="{{ $portalHint }}"><i class="bi bi-lock"></i> Portal tenant belum siap</button>
            @endif
            @if(! $tenantUsersReady)
                <a class="btn secondary" href="{{ route('central.tenants.users.create', $tenant) }}"><i class="bi bi-person-plus"></i> Tambah user tenant</a>
            @else
                <a class="btn secondary" href="{{ route('central.tenants.users.index', $tenant) }}"><i class="bi bi-people"></i> Kelola user tenant</a>
            @endif
        </div>
    </div>

    <div class="card section-gap">
        <h2>Lifecycle tenant</h2>
        <div class="setup-flow">
            <div class="setup-step {{ $domainVerified ? 'ready' : 'current' }}">
                <span class="setup-step-number">{!! $domainVerified ? '<i class="bi bi-check2"></i>' : '1' !!}</span>
                <div><strong>Verifikasi domain</strong><span>{{ $domainVerified ? 'Domain tenant sudah terverifikasi.' : 'Wajib selesai sebelum provisioning modul.' }}</span></div>
            </div>
            <div class="setup-step {{ $assignedModulesReady ? 'ready' : ($domainVerified ? 'current' : '') }}">
                <span class="setup-step-number">{!! $assignedModulesReady ? '<i class="bi bi-check2"></i>' : '2' !!}</span>
                <div><strong>Siapkan modul</strong><span>{{ $assignedModulesReady ? $enabledModules->count().' modul aktif sudah siap.' : 'Provision database/storage lalu aktifkan minimal satu modul.' }}</span></div>
            </div>
            <div class="setup-step {{ $tenant->status === 'active' ? 'ready' : ($tenantReadyForActivation ? 'current' : '') }}">
                <span class="setup-step-number">{!! $tenant->status === 'active' ? '<i class="bi bi-check2"></i>' : '3' !!}</span>
                <div><strong>Aktivasi tenant</strong><span>{{ $tenant->status === 'active' ? 'Tenant aktif dan siap digunakan.' : 'Langkah terakhir setelah domain dan modul siap.' }}</span></div>
            </div>
        </div>
        <div class="actions form-note-actions">
            <form method="post" action="{{ route('central.tenants.status.update', $tenant) }}" data-submit-once onsubmit="return confirm('Aktifkan tenant ini?')">
                @csrf
                @method('put')
                <input type="hidden" name="status" value="active">
                <button class="btn" type="submit" data-loading-text="Mengaktifkan..." @disabled($tenant->status === 'active' || ! $tenantReadyForActivation) title="{{ $activationHint }}"><i class="bi bi-check-circle"></i> Aktifkan tenant</button>
            </form>
            <form method="post" action="{{ route('central.tenants.status.update', $tenant) }}" data-submit-once onsubmit="return confirm('Suspend tenant ini? Akses tenant akan dihentikan.')">
                @csrf
                @method('put')
                <input type="hidden" name="status" value="suspended">
                <button class="btn danger" type="submit" data-loading-text="Memproses..." @disabled($tenant->status === 'suspended')><i class="bi bi-pause-circle"></i> Suspend</button>
            </form>
        </div>
        @if($tenant->status !== 'active' && ! $tenantReadyForActivation)
            <div class="form-note spaced">
                <div class="activation-blockers">
                    <div class="activation-blockers-head"><i class="bi bi-info-circle"></i> Yang harus diselesaikan sebelum mengaktifkan tenant</div>
                    @if(! $domainVerified)
                        <div class="blocker-item"><strong>Domain tenant</strong>Domain utama belum terverifikasi.</div>
                    @endif
                    @if($enabledModules->isEmpty())
                        <div class="blocker-item"><strong>Modul tenant</strong>Belum ada modul yang aktif.</div>
                    @endif
                    @if($moduleBlockers->isNotEmpty())
                        <div class="blocker-list">
                            @foreach($moduleBlockers as $blocker)
                                @php($reasons = collect([! $blocker->databaseConnection?->provisioned_at ? 'database belum siap' : null, ! $blocker->storage?->isReady() ? 'storage belum siap' : null])->filter()->implode(', '))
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
                            <form method="post" action="{{ route('central.tenants.domains.verify', [$tenant, $domain]) }}" data-submit-once>
                                @csrf
                                @method('put')
                                <button class="btn secondary" type="submit" data-loading-text="Memverifikasi...">Verify domain</button>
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
    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2 class="section-title">Modul tenant</h2>
                <p class="section-subtitle">Database, storage, provisioning, akses, dan settings dikelola terpisah untuk setiap modul.</p>
            </div>
            <span class="badge pending">{{ $modules->count() }} modul tersedia</span>
        </div>
        @if(! $domainVerified)
            <div class="form-note spaced"><i class="bi bi-shield-lock"></i> Verifikasi domain tenant terlebih dahulu. Provisioning dan aktivasi modul dikunci sampai domain terverifikasi.</div>
        @endif
        <div class="module-grid">
        @foreach($modules as $module)
            @php($assignment = $assignments->get($module->id))
            @php($featureCatalog = $module->featureCatalog())
            @php($databaseReady = (bool) $assignment?->databaseConnection?->provisioned_at)
            @php($storageReady = (bool) $assignment?->storage?->isReady())
            @php($latestOperation = $assignment?->provisioningOperations?->first())
            @php($effectiveMonthlyPrice = $assignment?->billablePriceCents() ?? (int) ($module->default_price_cents ?? 0))
            <article class="module-card">
                <div class="module-card-head">
                    <div class="module-card-title">
                        <span class="module-card-icon"><i class="bi bi-grid"></i></span>
                        <div><strong>{{ $module->name }}</strong><div class="module-card-key">{{ $module->key }}</div></div>
                    </div>
                    <span class="badge {{ $assignment?->is_enabled ? 'active' : 'pending' }}">{{ $assignment?->is_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                @if(session('status') && session('status_module_id') == $module->id)
                    <div class="module-feedback"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>
                @endif
                @if($errors->any() && old('_module_id') == $module->id)
                    <div class="module-feedback error"><i class="bi bi-exclamation-circle"></i><div><strong>Transaksi modul belum dapat diproses.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
                @endif
                <div class="module-readiness">
                    <div class="module-readiness-item"><span class="module-readiness-label">Database</span><span class="badge {{ $databaseReady ? 'ready' : 'missing' }}">{{ $databaseReady ? 'Siap' : 'Belum siap' }}</span></div>
                    <div class="module-readiness-item"><span class="module-readiness-label">Storage</span><span class="badge {{ $storageReady ? 'ready' : 'missing' }}">{{ $storageReady ? 'Siap' : 'Belum siap' }}</span></div>
                    <div class="module-readiness-item">
                        <span class="module-readiness-label">Provisioning</span>
                        @if($latestOperation)
                            <span class="badge {{ $latestOperation->status === 'succeeded' ? 'ready' : ($latestOperation->status === 'failed' ? 'missing' : 'pending') }}">{{ $latestOperation->status }}</span>
                            <span class="module-readiness-meta">{{ $latestOperation->started_at?->timezone($tenant->timezone)->format('d M Y H:i') }}</span>
                            @if($latestOperation->status === 'pending_remote')
                                <span class="module-readiness-meta">Menunggu callback sukses dari remote module.</span>
                            @endif
                        @else
                            <span class="muted">Belum ada</span>
                        @endif
                    </div>
                    <div class="module-readiness-item"><span class="module-readiness-label">Deployment</span><span class="badge {{ $module->isRemote() ? 'pending' : 'ready' }}">{{ $module->isRemote() ? 'Remote' : 'Embedded' }}</span></div>
                    <div class="module-readiness-item"><span class="module-readiness-label">Pricing</span><span class="badge {{ $assignment?->pricing_mode === 'negotiated' ? 'pending' : 'ready' }}">{{ $assignment?->pricingLabel() ?? 'Default' }}</span><span class="module-readiness-meta">{{ money_idr($effectiveMonthlyPrice) }}</span></div>
                </div>
                <div class="module-card-actions">
                    @if($assignment?->is_enabled)
                        <form method="post" action="{{ route('central.tenants.modules.update', [$tenant, $module]) }}" data-submit-once onsubmit="return confirm('Nonaktifkan modul {{ $module->name }} untuk tenant ini?')">@csrf @method('put')<input type="hidden" name="_module_id" value="{{ $module->id }}"><input type="hidden" name="enabled" value="0"><button class="btn danger" type="submit" data-loading-text="Menonaktifkan..."><i class="bi bi-pause-circle"></i> Nonaktifkan</button></form>
                    @else
                        @if(!$databaseReady || !$storageReady)
                            <form method="post" action="{{ route('central.tenants.modules.provision', [$tenant, $module]) }}" data-submit-once onsubmit="return confirm('Mulai provisioning database dan storage untuk modul {{ $module->name }}?')">@csrf<input type="hidden" name="_module_id" value="{{ $module->id }}"><button class="btn secondary" type="submit" data-loading-text="Provisioning..." @disabled(! $domainVerified)><i class="bi bi-database-gear"></i> Provisioning</button></form>
                        @endif
                        @if($module->isRemote() && $latestOperation?->status === 'pending_remote')
                            <form method="post" action="{{ route('central.tenants.modules.provision.retry', [$tenant, $module, $latestOperation]) }}" data-submit-once onsubmit="return confirm('Kirim ulang payload provisioning remote untuk modul {{ $module->name }}?')">@csrf<input type="hidden" name="_module_id" value="{{ $module->id }}"><button class="btn secondary" type="submit" data-loading-text="Retry..."><i class="bi bi-arrow-repeat"></i> Retry remote</button></form>
                            <form method="post" action="{{ route('central.tenants.modules.provision.fail', [$tenant, $module, $latestOperation]) }}" data-submit-once onsubmit="return confirm('Tandai provisioning remote ini sebagai failed?')">@csrf<input type="hidden" name="_module_id" value="{{ $module->id }}"><input type="hidden" name="message" value="Remote provisioning timed out."><button class="btn danger" type="submit" data-loading-text="Menutup..."><i class="bi bi-x-octagon"></i> Mark failed</button></form>
                        @elseif($module->isRemote() && $latestOperation?->status === 'failed')
                            <form method="post" action="{{ route('central.tenants.modules.provision.retry', [$tenant, $module, $latestOperation]) }}" data-submit-once onsubmit="return confirm('Retry provisioning remote untuk modul {{ $module->name }}?')">@csrf<input type="hidden" name="_module_id" value="{{ $module->id }}"><button class="btn secondary" type="submit" data-loading-text="Retry..."><i class="bi bi-arrow-repeat"></i> Retry remote</button></form>
                        @endif
                        <form method="post" action="{{ route('central.tenants.modules.update', [$tenant, $module]) }}" data-submit-once>@csrf @method('put')<input type="hidden" name="_module_id" value="{{ $module->id }}"><input type="hidden" name="enabled" value="1"><button class="btn" type="submit" data-loading-text="Mengaktifkan..." @disabled(! $domainVerified || !$databaseReady || !$storageReady)><i class="bi bi-play-circle"></i> Aktifkan</button></form>
                    @endif
                </div>
                <details class="module-settings" @if($errors->any() && old('_module_id') == $module->id) open @endif>
                    <summary><i class="bi bi-sliders"></i> Pengaturan modul</summary>
                    <form method="post" action="{{ route('central.tenants.modules.settings', [$tenant, $module]) }}" class="form-grid module-settings-form" data-submit-once data-pricing-form>
                        @csrf
                        @method('put')
                        <input type="hidden" name="_module_id" value="{{ $module->id }}">
                        <label class="field full">
                            <span>Expiry akses</span>
                            <input name="expires_at" type="datetime-local" value="{{ old('_module_id') == $module->id ? old('expires_at') : $assignment?->expires_at?->timezone($tenant->timezone)->format('Y-m-d\TH:i') }}">
                        </label>
                        <div class="form-section-head">
                            <span class="section-kicker">Pricing tenant-module</span>
                            <p>Invoice dibuat consolidated per tenant. Line item tetap memisahkan commissioning dan monthly per modul.</p>
                        </div>
                        <label class="field span-4">
                            <span>Mode pricing</span>
                            <select name="pricing_mode" required data-pricing-mode>
                                <option value="inherit" @selected(old('_module_id') == $module->id ? old('pricing_mode') === 'inherit' : ($assignment?->pricing_mode ?? 'inherit') === 'inherit')>Ikut default modul</option>
                                <option value="negotiated" @selected(old('_module_id') == $module->id ? old('pricing_mode') === 'negotiated' : ($assignment?->pricing_mode ?? 'inherit') === 'negotiated')>Harga nego</option>
                                <option value="free" @selected(old('_module_id') == $module->id ? old('pricing_mode') === 'free' : ($assignment?->pricing_mode ?? 'inherit') === 'free')>Free</option>
                            </select>
                        </label>
                        <div class="pricing-mode-panel span-8" data-pricing-panel>
                            <div class="pricing-mode-copy" data-pricing-copy="inherit">
                                <strong>Ikut default modul</strong>
                                <span>Invoice memakai harga default registry modul: {{ money_idr((int) ($module->default_price_cents ?? 0)) }}. Field harga nego tidak dipakai.</span>
                            </div>
                            <div class="pricing-mode-copy" data-pricing-copy="negotiated">
                                <strong>Harga nego</strong>
                                <span>Invoice memakai nilai di field Harga nego. Gunakan ini untuk deal khusus per tenant.</span>
                            </div>
                            <div class="pricing-mode-copy" data-pricing-copy="free">
                                <strong>Free</strong>
                                <span>Invoice monthly modul menjadi Rp 0, kecuali Monthly modul diisi sebagai override final.</span>
                            </div>
                        </div>
                        <label class="field span-4" data-negotiated-price-field>
                            <span>Harga nego</span>
                            <input name="negotiated_price_idr" type="text" inputmode="numeric" value="{{ old('_module_id') == $module->id ? old('negotiated_price_idr') : ($assignment?->negotiated_price_cents !== null ? number_format((int) ($assignment->negotiated_price_cents / 100), 0, ',', '.') : null) }}" data-negotiated-price data-currency-input>
                            <small class="muted" data-negotiated-help>Aktif dan wajib hanya saat mode pricing = Harga nego.</small>
                        </label>
                        <label class="field span-4">
                            <span>Currency</span>
                            <input name="price_currency" value="{{ old('_module_id') == $module->id ? old('price_currency', 'IDR') : ($assignment?->price_currency ?? 'IDR') }}" maxlength="3" required>
                        </label>
                        <label class="field full">
                            <span>Harga efektif invoice</span>
                            <input value="{{ money_idr($effectiveMonthlyPrice) }}" readonly data-effective-price data-default-price="{{ (int) ($module->default_price_cents ?? 0) }}" data-current-effective-price="{{ $effectiveMonthlyPrice }}">
                            <small class="muted" data-effective-help>Ini harga monthly yang akan dipakai invoice sekarang: override monthly, harga nego/free, atau default modul.</small>
                        </label>
                        <label class="field full">
                            <span>Catatan pricing</span>
                            <textarea name="pricing_notes" rows="2" maxlength="1000">{{ old('_module_id') == $module->id ? old('pricing_notes') : $assignment?->pricing_notes }}</textarea>
                        </label>
                        <label class="field span-4">
                            <span>Commissioning</span>
                            <input name="commissioning_price_idr" type="text" inputmode="numeric" value="{{ old('_module_id') == $module->id ? old('commissioning_price_idr') : number_format((int) (($assignment?->commissioning_price_cents ?? 0) / 100), 0, ',', '.') }}" data-currency-input>
                            <small class="muted">Nominal rupiah untuk setup/onboarding. Bisa 0 untuk promo atau bantuan UMKM.</small>
                        </label>
                        <label class="field span-4">
                            <span>Monthly modul</span>
                            <input name="monthly_price_idr" type="text" inputmode="numeric" value="{{ old('_module_id') == $module->id ? old('monthly_price_idr') : ($assignment?->monthly_price_cents !== null ? number_format((int) ($assignment->monthly_price_cents / 100), 0, ',', '.') : null) }}" data-monthly-override data-currency-input>
                            <small class="muted">Override final harga monthly dalam rupiah. Kosongkan agar sistem memakai Mode pricing.</small>
                        </label>
                        <label class="field span-4">
                            <span>Status commissioning</span>
                            <select name="commissioning_billing_status" required>
                                @foreach(['pending' => 'Belum ditagih', 'billed' => 'Sudah ditagih', 'paid' => 'Sudah dibayar', 'waived' => 'Dibebaskan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('_module_id') == $module->id ? old('commissioning_billing_status', 'pending') === $value : ($assignment?->commissioning_billing_status ?? 'pending') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="field span-4">
                            <span>Mulai billing monthly</span>
                            <input name="monthly_billing_starts_on" type="date" value="{{ old('_module_id') == $module->id ? old('monthly_billing_starts_on') : $assignment?->monthly_billing_starts_on?->format('Y-m-d') }}">
                        </label>
                        <div class="form-note full"><i class="bi bi-receipt"></i> UMKM dan enterprise sama-sama fleksibel: harga per modul bisa default, nego, free, atau override monthly khusus tenant ini.</div>
                        @if($featureCatalog !== [])
                            <div class="field full">
                                <span>Feature toggle</span>
                                <input type="hidden" name="_features_present" value="1">
                                <div class="feature-toggle-grid">
                                    @foreach($featureCatalog as $feature)
                                        @php($featureChecked = old('_module_id') == $module->id ? (bool) old('features.'.$feature['key']) : (bool) data_get($assignment?->settings ?? [], 'features.'.$feature['key'], $feature['default_enabled']))
                                        <label class="choice-card feature-toggle-card">
                                            <input type="checkbox" name="features[{{ $feature['key'] }}]" value="1" @checked($featureChecked)>
                                            <span class="choice-check"><i class="bi bi-check2"></i></span>
                                            <span class="choice-content">
                                                <span class="choice-title">{{ $feature['label'] }}</span>
                                                <span class="choice-desc">{{ $feature['description'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <small class="muted">Toggle ini berasal dari manifest modul dan disimpan scoped untuk tenant ini.</small>
                            </div>
                        @endif
                        <label class="field full">
                            <span>Settings JSON</span>
                            @php($rawSettings = $assignment?->settings)
                            @php($settingsForJson = $rawSettings === null || $rawSettings === [] ? new stdClass() : $rawSettings)
                            <textarea name="settings_json" rows="4">{{ old('_module_id') == $module->id ? old('settings_json') : json_encode($settingsForJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                            <small class="muted">Isi JSON object. Kosongkan dengan {} jika belum ada setting khusus.</small>
                        </label>
                        <div class="form-actions"><button class="btn" type="submit" data-loading-text="Menyimpan..."><i class="bi bi-check-circle"></i> Simpan pengaturan</button></div>
                    </form>
                </details>
            </article>
        @endforeach
        @if($modules->isEmpty())
            <div class="empty-state module-empty"><i class="bi bi-grid"></i><strong>Belum ada modul tersedia</strong><span>Tambahkan modul melalui registry Central.</span></div>
        @endif
        </div>
    </div>

    <div class="card section-gap">
        <div class="section-header">
            <div>
                <h2 class="section-title">Activity timeline</h2>
                <p class="section-subtitle">Jejak terbaru tenant dari audit log, provisioning, invoice, dan payment.</p>
            </div>
            <span class="badge pending">{{ $tenantTimeline->count() }} event</span>
        </div>
        @if($tenantTimeline->isNotEmpty())
            <div class="tenant-timeline">
                @foreach($tenantTimeline as $item)
                    <div class="tenant-timeline-item">
                        <span class="tenant-timeline-icon">
                            <i class="bi {{ match($item['source']) {
                                'Invoice' => 'bi-receipt',
                                'Payment' => 'bi-cash-stack',
                                'Provisioning' => 'bi-database-gear',
                                default => 'bi-shield-check',
                            } }}"></i>
                        </span>
                        <div>
                            <div class="tenant-timeline-title">
                                <span class="badge {{ $item['badge'] }}">{{ $item['source'] }}</span>
                                <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                            </div>
                            <div class="tenant-timeline-desc">{{ $item['description'] }}</div>
                        </div>
                        <div class="tenant-timeline-time">{{ $item['occurred_at']->timezone($tenant->timezone)->format('d M Y H:i') }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state"><i class="bi bi-clock-history"></i><strong>Belum ada aktivitas</strong><span>Event tenant, billing, payment, dan provisioning akan muncul di sini.</span></div>
        @endif
    </div>
</x-central.layouts.app>
