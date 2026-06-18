<?php

namespace App\Tenancy;

use App\Models\Central\TenantModule;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Config;

class TenantDatabaseManager
{
    private ?string $activeConnection = null;

    public function __construct(
        private readonly TenantContext $context,
        private readonly DatabaseManager $database,
        private readonly TenantDatabaseConfigurator $configurator,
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

        $this->disconnect();

        $name = $this->configurator->configure($assignment, $assignment->databaseConnection);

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
