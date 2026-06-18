<?php

namespace App\Modules\Definitions;

use App\Modules\BaseModuleDefinition;

class HrisModule extends BaseModuleDefinition
{
    public function key(): string
    {
        return 'hris';
    }

    public function name(): string
    {
        return 'HRIS';
    }

    public function defaultSettings(): array
    {
        return [
            'max_employees' => 50,
            'payroll_enabled' => false,
        ];
    }
}
