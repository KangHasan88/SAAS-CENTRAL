<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class CentralSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
