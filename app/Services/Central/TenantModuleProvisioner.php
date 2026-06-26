<?php

namespace App\Services\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleProvisioningOperation;
use App\Models\Central\TenantModuleStorage;
use App\Modules\ModuleDefinitionRegistry;
use App\Tenancy\TenantDatabaseConfigurator;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class TenantModuleProvisioner
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly TenantDatabaseConfigurator $configurator,
        private readonly DatabaseManager $database,
        private readonly ModuleDefinitionRegistry $definitions,
        private readonly RemoteModuleProvisioningSigner $remoteSigner,
    ) {}

    public function provision(Tenant $tenant, Module $module, ?int $actorUserId = null): TenantModule
    {
        if (! $tenant->domains()->whereNotNull('verified_at')->exists()) {
            throw ValidationException::withMessages([
                'module' => 'Verifikasi domain tenant sebelum melakukan provisioning modul.',
            ]);
        }

        if (! $module->is_available) {
            throw ValidationException::withMessages(['module' => 'Modul sedang dinonaktifkan oleh platform.']);
        }

        $assignment = TenantModule::query()->firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'module_id' => $module->getKey()],
            ['is_enabled' => false],
        );
        $assignment->loadMissing('module');

        $operation = TenantModuleProvisioningOperation::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'initiated_by_user_id' => $actorUserId,
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            if ($module->isRemote()) {
                $this->prepareRemoteProvisioning($assignment, $operation);
            } else {
                $this->provisionStorage($assignment);
                $this->provisionDatabase($assignment);

                $operation->forceFill([
                    'status' => 'succeeded',
                    'message' => 'Provisioning completed.',
                    'metadata' => ['deployment_mode' => 'embedded'],
                    'finished_at' => now(),
                ])->save();
            }

            $this->audit->record('central.module.provisioned', $assignment, tenant: $tenant);

            return $assignment->fresh(['databaseConnection', 'storage']) ?? $assignment;
        } catch (\Throwable $exception) {
            $operation->forceFill([
                'status' => 'failed',
                'message' => mb_substr($exception->getMessage(), 0, 255),
                'finished_at' => now(),
            ])->save();

            throw $exception;
        }
    }

    public function retryRemote(
        TenantModuleProvisioningOperation $operation,
        ?int $actorUserId = null,
    ): TenantModule {
        $operation->loadMissing('tenantModule.tenant', 'tenantModule.module');

        $assignment = $operation->tenantModule;
        $tenant = $assignment->tenant;
        $module = $assignment->module;

        if (! $module->isRemote()) {
            throw ValidationException::withMessages(['module' => 'Retry hanya tersedia untuk remote module.']);
        }

        if ($operation->status === 'pending_remote') {
            $operation->forceFill([
                'status' => 'failed',
                'message' => 'Remote provisioning superseded by operator retry.',
                'finished_at' => now(),
            ])->save();
        }

        $newAssignment = $this->provision($tenant, $module, $actorUserId);

        $this->audit->record(
            'central.remote_module.provisioning_retry',
            $operation,
            tenant: $tenant,
        );

        return $newAssignment;
    }

    public function markRemoteFailed(
        TenantModuleProvisioningOperation $operation,
        ?string $message = null,
    ): TenantModuleProvisioningOperation {
        $operation->loadMissing('tenantModule.tenant', 'tenantModule.storage');

        if ($operation->status !== 'pending_remote') {
            throw ValidationException::withMessages([
                'operation' => 'Hanya remote provisioning pending yang dapat ditutup manual.',
            ]);
        }

        $operation->forceFill([
            'status' => 'failed',
            'message' => mb_substr($message ?: 'Remote provisioning marked failed by operator.', 0, 255),
            'finished_at' => now(),
        ])->save();

        $operation->tenantModule->storage?->forceFill(['status' => 'failed'])->save();

        $this->audit->record(
            'central.remote_module.provisioning_dead_lettered',
            $operation,
            tenant: $operation->tenantModule->tenant,
        );

        return $operation;
    }

    private function prepareRemoteProvisioning(
        TenantModule $assignment,
        TenantModuleProvisioningOperation $operation,
    ): void {
        $assignment->loadMissing(['module', 'tenant.domains']);
        $module = $assignment->module;
        $launchUrl = $module->launchUrl();

        abort_if($launchUrl === null, 422, 'Remote module endpoint is not configured.');

        $payload = $this->remoteSigner->signedPayload($assignment, $operation->getKey());

        TenantModuleDatabase::query()->updateOrCreate(
            ['tenant_module_id' => $assignment->getKey()],
            [
                'driver' => 'remote',
                'host' => $module->remote_base_url,
                'port' => 0,
                'database' => $module->key,
                'username' => 'remote',
                'password' => 'remote',
                'options' => [
                    'health_url' => $module->healthUrl(),
                    'launch_url' => $module->launchUrl(),
                    'operation_id' => $operation->getKey(),
                ],
                'provisioned_at' => now(),
            ],
        );

        TenantModuleStorage::query()->updateOrCreate(
            ['tenant_module_id' => $assignment->getKey()],
            ['driver' => 'remote', 'status' => 'ready', 'provisioned_at' => now()],
        );

        $operation->forceFill([
            'status' => 'pending_remote',
            'message' => 'Remote provisioning request prepared. Send metadata payload to module service.',
            'metadata' => [
                'deployment_mode' => 'remote',
                'remote_base_url' => $module->remote_base_url,
                'health_url' => $module->healthUrl(),
                'launch_url' => $module->launchUrl(),
                'payload' => $payload,
            ],
            'finished_at' => now(),
        ])->save();
    }

    private function provisionStorage(TenantModule $assignment): void
    {
        $root = rtrim(config('tenancy.local_storage_root'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.$assignment->tenant_id
            .DIRECTORY_SEPARATOR.$assignment->module->key;

        File::ensureDirectoryExists($root, 0750, true);

        TenantModuleStorage::query()->updateOrCreate(
            ['tenant_module_id' => $assignment->getKey()],
            ['driver' => 'local', 'status' => 'ready', 'provisioned_at' => now()],
        );
    }

    private function provisionDatabase(TenantModule $assignment): void
    {
        abort_unless(config('tenancy.allow_sqlite_tenant_databases'), 403, 'SQLite tenant databases are disabled.');

        $path = TenantDatabaseConfigurator::sqlitePath($assignment->tenant_id, $assignment->module->key);
        File::ensureDirectoryExists(dirname($path), 0750, true);

        if (! File::exists($path)) {
            File::put($path, '');
            @chmod($path, 0640);
        }

        $record = TenantModuleDatabase::query()->updateOrCreate(
            ['tenant_module_id' => $assignment->getKey()],
            [
                'driver' => 'sqlite',
                'host' => 'local',
                'port' => 0,
                'database' => $path,
                'username' => 'local',
                'password' => 'local',
                'provisioned_at' => now(),
            ],
        );

        $assignment->setRelation('databaseConnection', $record);
        $assignment->loadMissing('module');
        $definition = $this->definitions->forModule($assignment->module);
        $connection = $this->configurator->configure($assignment, $record);
        $this->database->purge($connection);

        try {
            $definition->install($assignment, $connection);

            $this->database->connection($connection)->table('module_installations')->updateOrInsert(
                ['tenant_id' => $assignment->tenant_id, 'module_key' => $assignment->module->key],
                ['schema_version' => $definition->schemaVersion(), 'updated_at' => now(), 'created_at' => now()],
            );
        } finally {
            $this->database->purge($connection);
        }
    }
}
