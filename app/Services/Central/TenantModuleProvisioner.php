<?php

namespace App\Services\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleProvisioningOperation;
use App\Models\Central\TenantModuleStorage;
use App\Tenancy\TenantDatabaseConfigurator;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TenantModuleProvisioner
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly TenantDatabaseConfigurator $configurator,
        private readonly DatabaseManager $database,
    ) {}

    public function provision(Tenant $tenant, Module $module, ?int $actorUserId = null): TenantModule
    {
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
            $this->provisionStorage($assignment);
            $this->provisionDatabase($assignment);

            $operation->forceFill([
                'status' => 'succeeded',
                'message' => 'Provisioning completed.',
                'finished_at' => now(),
            ])->save();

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
        $connection = $this->configurator->configure($assignment, $record);
        $this->database->purge($connection);

        try {
            if (! Schema::connection($connection)->hasTable('module_installations')) {
                Schema::connection($connection)->create('module_installations', function ($table): void {
                    $table->id();
                    $table->uuid('tenant_id');
                    $table->string('module_key', 50);
                    $table->string('schema_version', 20)->default('v1');
                    $table->timestamps();
                    $table->unique(['tenant_id', 'module_key']);
                });
            }

            $this->database->connection($connection)->table('module_installations')->updateOrInsert(
                ['tenant_id' => $assignment->tenant_id, 'module_key' => $assignment->module->key],
                ['schema_version' => 'v1', 'updated_at' => now(), 'created_at' => now()],
            );
        } finally {
            $this->database->purge($connection);
        }
    }
}
