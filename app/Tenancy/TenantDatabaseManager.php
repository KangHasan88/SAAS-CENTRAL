<?php

namespace App\Tenancy;

use App\Models\Central\TenantModule;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

class TenantDatabaseManager
{
    private const ALLOWED_DRIVERS = ['mysql', 'pgsql'];

    private ?string $activeConnection = null;

    public function __construct(
        private readonly TenantContext $context,
        private readonly DatabaseManager $database,
    ) {}

    public function connect(string $moduleKey): string
    {
        $assignment = TenantModule::query()
            ->with(['module', 'databaseConnection'])
            ->where('tenant_id', $this->context->tenant()->getKey())
            ->whereHas('module', fn ($query) => $query
                ->where('key', $moduleKey)
                ->where('is_available', true))
            ->first();

        if (! $assignment?->grantsAccess() || ! $assignment->databaseConnection) {
            throw (new ModelNotFoundException)->setModel(TenantModule::class);
        }

        $record = $assignment->databaseConnection;

        if (! in_array($record->driver, self::ALLOWED_DRIVERS, true)) {
            throw new InvalidArgumentException('Unsupported tenant database driver.');
        }

        $name = 'tenant_'.hash('sha256', $assignment->tenant_id.':'.$moduleKey);

        $this->disconnect();

        Config::set("database.connections.{$name}", array_filter([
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
        ], static fn ($value) => $value !== null));

        $this->database->purge($name);

        try {
            $this->database->connection($name)->getPdo();
            $this->activeConnection = $name;
        } catch (\Throwable $exception) {
            $this->database->purge($name);
            Config::set("database.connections.{$name}", null);

            throw $exception;
        }

        return $name;
    }

    public function disconnect(): void
    {
        if ($this->activeConnection === null) {
            return;
        }

        $this->database->purge($this->activeConnection);
        Config::set("database.connections.{$this->activeConnection}", null);
        $this->activeConnection = null;
    }
}
