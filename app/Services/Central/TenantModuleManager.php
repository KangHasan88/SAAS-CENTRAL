<?php

namespace App\Services\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Modules\ModuleDefinitionRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantModuleManager
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ModuleDefinitionRegistry $definitions,
    ) {}

    public function setEnabled(Tenant $tenant, Module $module, bool $enabled): TenantModule
    {
        return DB::transaction(function () use ($tenant, $module, $enabled): TenantModule {
            $assignment = TenantModule::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('module_id', $module->getKey())
                ->lockForUpdate()
                ->first();

            $assignment ??= TenantModule::query()->create([
                'tenant_id' => $tenant->getKey(),
                'module_id' => $module->getKey(),
                'is_enabled' => false,
            ]);

            $oldValues = $assignment->only(['is_enabled', 'enabled_at', 'disabled_at']);

            if ($enabled) {
                if (! $tenant->domains()->whereNotNull('verified_at')->exists()) {
                    throw ValidationException::withMessages([
                        'enabled' => 'Verifikasi domain tenant sebelum mengaktifkan modul.',
                    ]);
                }

                $assignment->loadMissing(['databaseConnection', 'storage']);

                if (! $module->is_available) {
                    throw ValidationException::withMessages([
                        'enabled' => 'Modul sedang dinonaktifkan oleh platform.',
                    ]);
                }

                if (! $assignment->databaseConnection?->provisioned_at) {
                    throw ValidationException::withMessages([
                        'enabled' => 'Database tenant-modul belum selesai diprovisioning.',
                    ]);
                }

                if (! $assignment->storage?->isReady()) {
                    throw ValidationException::withMessages([
                        'enabled' => 'Storage tenant-modul belum siap.',
                    ]);
                }

                if ($module->isRemote() && ! $assignment->provisioningSucceeded()) {
                    throw ValidationException::withMessages([
                        'enabled' => 'Remote module belum mengirim provisioning callback sukses.',
                    ]);
                }
            }

            $assignment->forceFill([
                'is_enabled' => $enabled,
                'enabled_at' => $enabled ? now() : $assignment->enabled_at,
                'disabled_at' => $enabled ? null : now(),
            ])->save();

            $this->audit->record(
                $enabled ? 'central.module.enabled' : 'central.module.disabled',
                $assignment,
                $oldValues,
                $assignment->only(['is_enabled', 'enabled_at', 'disabled_at']),
                $tenant,
            );

            return $assignment;
        });
    }

    public function updateSettings(Tenant $tenant, Module $module, array $settings, ?string $expiresAt = null): TenantModule
    {
        return DB::transaction(function () use ($tenant, $module, $settings, $expiresAt): TenantModule {
            $assignment = TenantModule::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('module_id', $module->getKey())
                ->lockForUpdate()
                ->first();

            $assignment ??= TenantModule::query()->create([
                'tenant_id' => $tenant->getKey(),
                'module_id' => $module->getKey(),
                'is_enabled' => false,
            ]);

            $oldValues = $assignment->only(['settings', 'expires_at']);

            $definition = $this->definitions->forModule($module);

            $assignment->forceFill([
                'settings' => array_replace_recursive($definition->defaultSettings(), $settings),
                'expires_at' => $expiresAt,
            ])->save();

            $this->audit->record(
                'central.module.settings_updated',
                $assignment,
                $oldValues,
                $assignment->only(['settings', 'expires_at']),
                $tenant,
            );

            return $assignment;
        });
    }
}
