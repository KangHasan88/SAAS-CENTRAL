<?php

namespace App\Modules;

use App\Models\Central\Module;
use App\Modules\Contracts\ModuleDefinition;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ModuleDefinitionRegistry
{
    public function __construct(private readonly Container $container) {}

    public function forModule(Module $module): ModuleDefinition
    {
        $definition = $this->definitions()->get($module->key);

        if ($definition instanceof ModuleDefinition) {
            return $definition;
        }

        return new GenericModuleDefinition($module->key, $module->name);
    }

    public function definitions(): Collection
    {
        return collect(config('modules.definitions', []))
            ->map(function (string $definitionClass): ModuleDefinition {
                $definition = $this->container->make($definitionClass);

                if (! $definition instanceof ModuleDefinition) {
                    throw new InvalidArgumentException("Module definition [{$definitionClass}] must implement ModuleDefinition.");
                }

                return $definition;
            })
            ->keyBy(fn (ModuleDefinition $definition): string => $definition->key());
    }
}
