<?php

namespace App\Modules\Contracts;

use App\Models\Central\TenantModule;

interface ModuleDefinition
{
    public function key(): string;

    public function name(): string;

    public function description(): string;

    public function schemaVersion(): string;

    public function defaultSettings(): array;

    public function navigation(): array;

    public function transactionSections(): array;

    public function permissions(): array;

    public function workflowStates(): array;

    public function numbering(): array;

    public function reports(): array;

    public function install(TenantModule $assignment, string $connection): void;
}
