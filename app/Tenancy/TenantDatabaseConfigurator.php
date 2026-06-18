<?php

namespace App\Tenancy;

use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleDatabase;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

class TenantDatabaseConfigurator
{
    public function configure(TenantModule $assignment, TenantModuleDatabase $record): string
    {
        $name = self::connectionName($assignment->tenant_id, $assignment->module->key);

        Config::set("database.connections.{$name}", match ($record->driver) {
            'sqlite' => $this->sqliteConfig($assignment, $record),
            'mysql', 'pgsql' => $this->serverConfig($record),
            default => throw new InvalidArgumentException('Unsupported tenant database driver.'),
        });

        return $name;
    }

    public static function connectionName(string $tenantId, string $moduleKey): string
    {
        return 'tenant_'.hash('sha256', $tenantId.':'.$moduleKey);
    }

    public static function sqlitePath(string $tenantId, string $moduleKey): string
    {
        return rtrim(config('tenancy.local_database_root'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.$tenantId
            .DIRECTORY_SEPARATOR.$moduleKey.'.sqlite';
    }

    private function sqliteConfig(TenantModule $assignment, TenantModuleDatabase $record): array
    {
        abort_unless(config('tenancy.allow_sqlite_tenant_databases'), 403, 'SQLite tenant databases are disabled.');

        $expected = self::sqlitePath($assignment->tenant_id, $assignment->module->key);

        if (! hash_equals($expected, $record->database)) {
            throw new InvalidArgumentException('Tenant database path does not match the expected boundary.');
        }

        return ['driver' => 'sqlite', 'database' => $expected, 'prefix' => '', 'foreign_key_constraints' => true];
    }

    private function serverConfig(TenantModuleDatabase $record): array
    {
        return array_filter([
            'driver' => $record->driver,
            'host' => $record->host,
            'port' => $record->port,
            'database' => $record->database,
            'username' => $record->username,
            'password' => $record->password,
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'options' => config("tenancy.database_options.{$record->driver}", []),
        ], static fn ($value) => $value !== null);
    }
}
