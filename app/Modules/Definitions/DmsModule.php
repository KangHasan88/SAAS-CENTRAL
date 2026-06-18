<?php

namespace App\Modules\Definitions;

use App\Modules\BaseModuleDefinition;

class DmsModule extends BaseModuleDefinition
{
    public function key(): string
    {
        return 'dms';
    }

    public function name(): string
    {
        return 'Document Management';
    }

    public function defaultSettings(): array
    {
        return [
            'max_storage_mb' => 1024,
            'allowed_extensions' => ['pdf', 'docx', 'xlsx', 'jpg', 'png'],
        ];
    }
}
