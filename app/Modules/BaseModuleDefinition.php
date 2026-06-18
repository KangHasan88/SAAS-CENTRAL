<?php

namespace App\Modules;

use App\Models\Central\TenantModule;
use App\Modules\Contracts\ModuleDefinition;
use Illuminate\Support\Facades\Schema;

abstract class BaseModuleDefinition implements ModuleDefinition
{
    public function schemaVersion(): string
    {
        return 'v1';
    }

    public function defaultSettings(): array
    {
        return [];
    }

    public function install(TenantModule $assignment, string $connection): void
    {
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
    }
}
