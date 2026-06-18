<?php

namespace App\Modules\Contracts;

use App\Models\Central\TenantModule;

interface ModuleDefinition
{
    public function key(): string;

    public function name(): string;

    public function schemaVersion(): string;

    public function defaultSettings(): array;

    public function install(TenantModule $assignment, string $connection): void;
}
