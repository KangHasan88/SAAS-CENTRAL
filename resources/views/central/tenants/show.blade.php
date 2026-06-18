<x-central.layouts.app :title="$tenant->name">
    <x-slot:topAction><a class="btn secondary" href="{{ route('central.tenants.index') }}">Kembali</a></x-slot:topAction>
    <div class="grid">
        <div class="card metric"><span class="muted">Status</span><strong style="font-size:20px"><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></strong></div>
        <div class="card metric"><span class="muted">Slug</span><strong style="font-size:20px">{{ $tenant->slug }}</strong></div>
        <div class="card metric"><span class="muted">Zona waktu</span><strong style="font-size:20px">{{ $tenant->timezone }}</strong></div>
        <div class="card metric"><span class="muted">Domain</span><strong style="font-size:16px">{{ $tenant->domains->first()?->host ?? 'Belum ada' }}</strong></div>
    </div>

    <div class="card" style="margin-top:20px">
        <h2>Lifecycle tenant</h2>
        <div class="actions" style="margin-bottom:16px">
            <form method="post" action="{{ route('central.tenants.status.update', $tenant) }}">
                @csrf
                @method('put')
                <input type="hidden" name="status" value="active">
                <button class="btn" type="submit" @disabled($tenant->status === 'active' || ! $tenant->domains->contains(fn ($domain) => $domain->verified_at !== null))>Activate</button>
            </form>
            <form method="post" action="{{ route('central.tenants.status.update', $tenant) }}">
                @csrf
                @method('put')
                <input type="hidden" name="status" value="suspended">
                <button class="btn danger" type="submit" @disabled($tenant->status === 'suspended')>Suspend</button>
            </form>
        </div>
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
        <h2>Modul tenant</h2>
        <table class="table"><thead><tr><th>Modul</th><th>Database</th><th>Storage</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @foreach($modules as $module)
            @php($assignment = $assignments->get($module->id))
            @php($databaseReady = (bool) $assignment?->databaseConnection?->provisioned_at)
            @php($storageReady = (bool) $assignment?->storage?->isReady())
            <tr>
                <td><strong>{{ $module->name }}</strong><div class="muted">{{ $module->key }}</div></td>
                <td><span class="badge {{ $databaseReady ? 'ready' : 'missing' }}">{{ $databaseReady ? 'ready' : 'belum siap' }}</span></td>
                <td><span class="badge {{ $storageReady ? 'ready' : 'missing' }}">{{ $storageReady ? 'ready' : 'belum siap' }}</span></td>
                <td><span class="badge {{ $assignment?->is_enabled ? 'active' : 'pending' }}">{{ $assignment?->is_enabled ? 'enabled' : 'disabled' }}</span></td>
                <td>
                    @if($assignment?->is_enabled)
                        <form method="post" action="{{ route('central.tenants.modules.update', [$tenant, $module]) }}">@csrf @method('put')<input type="hidden" name="enabled" value="0"><button class="btn danger" type="submit">Disable</button></form>
                    @else
                        <div class="actions">
                            @if(!$databaseReady || !$storageReady)
                                <form method="post" action="{{ route('central.tenants.modules.provision', [$tenant, $module]) }}">@csrf<button class="btn secondary" type="submit">Provision</button></form>
                            @endif
                            <form method="post" action="{{ route('central.tenants.modules.update', [$tenant, $module]) }}">@csrf @method('put')<input type="hidden" name="enabled" value="1"><button class="btn" type="submit" @disabled(!$databaseReady || !$storageReady)>Enable</button></form>
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody></table>
    </div>
</x-central.layouts.app>
