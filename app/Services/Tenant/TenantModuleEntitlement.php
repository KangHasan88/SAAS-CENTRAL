<?php

namespace App\Services\Tenant;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TenantModuleEntitlement
{
    public function readyAssignmentsForTenant(Tenant $tenant): Collection
    {
        return $this->baseQuery($tenant)
            ->with(['module', 'databaseConnection', 'storage'])
            ->ready()
            ->orderBy('enabled_at')
            ->get();
    }

    public function findReadyAssignment(Tenant|string $tenant, Module|string|int $module): ?TenantModule
    {
        if ($tenant instanceof Tenant) {
            return $this->decision($tenant, $module)->assignmentIfAllowed();
        }

        return $this->baseQuery($tenant, $module)
            ->with(['tenant', 'module', 'databaseConnection', 'storage'])
            ->ready()
            ->first();
    }

    public function decision(Tenant $tenant, Module|string|int $module): TenantModuleAccessDecision
    {
        if (! $tenant->isActive()) {
            return TenantModuleAccessDecision::deny(
                'tenant_inactive', 404, 'Portal tenant tidak tersedia',
                'Tenant sedang tidak aktif.', 'Hubungi administrator Central untuk memeriksa status tenant.', 'bi-building-lock',
            );
        }

        $assignment = TenantModule::query()
            ->forTenant($tenant)
            ->with(['tenant', 'module', 'databaseConnection', 'storage'])
            ->whereHas('module', function (Builder $query) use ($module): void {
                if ($module instanceof Module) {
                    $query->whereKey($module->getKey());
                } elseif (is_int($module) || ctype_digit((string) $module)) {
                    $query->whereKey((int) $module);
                } else {
                    $query->where('key', $module);
                }
            })
            ->first();

        if (! $assignment) {
            return TenantModuleAccessDecision::deny(
                'not_assigned', 403, 'Akses modul belum diberikan',
                'Modul ini belum menjadi bagian dari entitlement tenant.',
                'Hubungi administrator Central untuk menambahkan modul ke tenant.', 'bi-grid',
            );
        }

        $registeredModule = $assignment->module;
        if (! $registeredModule->is_available) {
            return TenantModuleAccessDecision::deny(
                'platform_disabled', 403, 'Modul sedang dinonaktifkan',
                'Modul dinonaktifkan pada level platform.',
                'Tunggu administrator platform mengaktifkan kembali modul.', 'bi-pause-circle', $assignment,
            );
        }
        if (! $assignment->is_enabled || $assignment->enabled_at === null || $assignment->disabled_at !== null) {
            return TenantModuleAccessDecision::deny(
                'tenant_disabled', 403, 'Modul tenant belum aktif',
                'Akses modul untuk tenant ini sedang nonaktif.',
                'Hubungi administrator Central untuk memeriksa entitlement modul.', 'bi-lock', $assignment,
            );
        }
        if ($assignment->expires_at?->isPast()) {
            return TenantModuleAccessDecision::deny(
                'expired', 403, 'Akses modul telah berakhir',
                'Masa berlaku entitlement modul tenant sudah berakhir.',
                'Hubungi administrator Central untuk memperpanjang akses modul.', 'bi-calendar-x', $assignment,
            );
        }
        if ($assignment->databaseConnection?->provisioned_at === null) {
            return TenantModuleAccessDecision::deny(
                'database_not_ready', 503, 'Database modul belum siap',
                'Provisioning database modul belum selesai.',
                'Coba kembali setelah administrator menyelesaikan provisioning.', 'bi-database-exclamation', $assignment,
            );
        }
        if (! $assignment->storage?->isReady()) {
            return TenantModuleAccessDecision::deny(
                'storage_not_ready', 503, 'Storage modul belum siap',
                'Storage terisolasi untuk modul ini belum tersedia.',
                'Coba kembali setelah administrator menyelesaikan provisioning.', 'bi-device-hdd', $assignment,
            );
        }
        if ($registeredModule->isRemote() && $registeredModule->remote_health_status === 'down') {
            return TenantModuleAccessDecision::deny(
                'remote_down', 503, 'Modul remote sedang tidak tersedia',
                'Service modul melaporkan status down dan akses sementara dihentikan.',
                'Coba kembali beberapa saat lagi atau hubungi administrator bila gangguan berlanjut.', 'bi-cloud-slash', $assignment,
            );
        }
        if ($registeredModule->isRemote() && $registeredModule->launchUrl() === null) {
            return TenantModuleAccessDecision::deny(
                'remote_not_configured', 503, 'Konfigurasi modul belum lengkap',
                'Endpoint launch modul remote belum dikonfigurasi.',
                'Hubungi administrator Central untuk melengkapi endpoint modul.', 'bi-sliders', $assignment,
            );
        }

        return TenantModuleAccessDecision::allow($assignment);
    }

    public function findReadyRemoteAssignment(array $payload): ?TenantModule
    {
        return $this->baseQuery((string) ($payload['tenant_id'] ?? ''))
            ->with(['tenant', 'module'])
            ->whereKey((int) ($payload['tenant_module_id'] ?? 0))
            ->whereHas('module', fn (Builder $query) => $query
                ->where('key', (string) ($payload['module_key'] ?? ''))
                ->where('deployment_mode', 'remote'))
            ->ready()
            ->first();
    }

    private function baseQuery(Tenant|string $tenant, Module|string|int|null $module = null): Builder
    {
        $query = TenantModule::query()
            ->whereHas('tenant', fn (Builder $query) => $query->where('status', 'active'))
            ->forTenant($tenant)
            ->granted();

        if ($module !== null) {
            $query->forAvailableModule($module);
        } else {
            $query->whereHas('module', fn (Builder $query) => $query->where('is_available', true));
        }

        return $query;
    }
}
