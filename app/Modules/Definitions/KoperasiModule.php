<?php

namespace App\Modules\Definitions;

use App\Modules\BaseModuleDefinition;

class KoperasiModule extends BaseModuleDefinition
{
    public function key(): string
    {
        return 'koperasi';
    }

    public function name(): string
    {
        return 'Koperasi';
    }

    public function defaultSettings(): array
    {
        return [
            'savings_enabled' => true,
            'loan_enabled' => true,
        ];
    }
}
