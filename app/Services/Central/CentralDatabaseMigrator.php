<?php

namespace App\Services\Central;

use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

class CentralDatabaseMigrator
{
    private const TABLES = [
        'users',
        'tenants',
        'modules',
        'tenant_domains',
        'tenant_modules',
        'tenant_module_databases',
        'tenant_module_storages',
        'tenant_users',
        'tenant_module_provisioning_operations',
        'audit_logs',
    ];

    public function __construct(private readonly DatabaseManager $database) {}

    public function inspect(string $sourceName, string $targetName): array
    {
        $source = $this->database->connection($sourceName);
        $target = $this->database->connection($targetName);
        $this->assertDistinct($sourceName, $targetName, $source, $target);

        $counts = [];
        foreach (self::TABLES as $table) {
            if (! $source->getSchemaBuilder()->hasTable($table)) {
                throw ValidationException::withMessages(['source' => "Source table {$table} is missing."]);
            }
            if (! $target->getSchemaBuilder()->hasTable($table)) {
                throw ValidationException::withMessages(['target' => "Target table {$table} is missing. Run migrations on the dedicated target first."]);
            }

            $sourceCount = $source->table($table)->count();
            $targetCount = $target->table($table)->count();
            $counts[$table] = ['source' => $sourceCount, 'target' => $targetCount];
        }

        return [
            'target_database' => (string) $target->getDatabaseName(),
            'target_driver' => $target->getDriverName(),
            'tables' => $counts,
            'target_empty' => collect($counts)->every(fn (array $count): bool => $count['target'] === 0),
        ];
    }

    public function migrate(string $sourceName, string $targetName): array
    {
        $report = $this->inspect($sourceName, $targetName);
        if (! $report['target_empty']) {
            throw ValidationException::withMessages(['target' => 'Target Central database is not empty. Migration was refused.']);
        }

        $source = $this->database->connection($sourceName);
        $target = $this->database->connection($targetName);

        $target->transaction(function () use ($source, $target): void {
            foreach (self::TABLES as $table) {
                $source->table($table)->orderBy($this->primaryKey($table))->chunk(250, function ($rows) use ($target, $table): void {
                    $payload = $rows->map(fn (object $row): array => (array) $row)->all();
                    if ($payload !== []) {
                        $target->table($table)->insert($payload);
                    }
                });
            }

            foreach (self::TABLES as $table) {
                $sourceCount = $source->table($table)->count();
                $targetCount = $target->table($table)->count();
                if ($sourceCount !== $targetCount) {
                    throw new \RuntimeException("Row-count mismatch for {$table}: source {$sourceCount}, target {$targetCount}.");
                }
            }
        }, 1);

        return $this->inspect($sourceName, $targetName);
    }

    private function assertDistinct(string $sourceName, string $targetName, Connection $source, Connection $target): void
    {
        if ($sourceName === $targetName) {
            throw ValidationException::withMessages(['target' => 'Source and target connection must be different.']);
        }

        $sourceFingerprint = implode('|', [$source->getDriverName(), $source->getConfig('host'), $source->getConfig('port'), $source->getDatabaseName()]);
        $targetFingerprint = implode('|', [$target->getDriverName(), $target->getConfig('host'), $target->getConfig('port'), $target->getDatabaseName()]);
        if ($sourceFingerprint === $targetFingerprint) {
            throw ValidationException::withMessages(['target' => 'Source and target resolve to the same database.']);
        }

        if (! app()->environment('testing') && ! in_array($target->getDriverName(), ['mysql', 'pgsql'], true)) {
            throw ValidationException::withMessages(['target' => 'Production target must use MySQL or PostgreSQL.']);
        }
    }

    private function primaryKey(string $table): string
    {
        return 'id';
    }
}
