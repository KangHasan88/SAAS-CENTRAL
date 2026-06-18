<?php

namespace App\Modules;

class GenericModuleDefinition extends BaseModuleDefinition
{
    public function __construct(
        private readonly string $key,
        private readonly string $name,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function name(): string
    {
        return $this->name;
    }
}
