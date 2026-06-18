<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantModuleDatabase extends Model
{
    protected $fillable = [
        'tenant_module_id', 'driver', 'host', 'port', 'database', 'username',
        'password', 'options', 'provisioned_at', 'last_migrated_at',
    ];

    protected $hidden = ['host', 'database', 'username', 'password', 'options'];

    protected function casts(): array
    {
        return [
            'host' => 'encrypted',
            'database' => 'encrypted',
            'username' => 'encrypted',
            'password' => 'encrypted',
            'options' => 'encrypted:array',
            'provisioned_at' => 'immutable_datetime',
            'last_migrated_at' => 'immutable_datetime',
        ];
    }

    public function tenantModule(): BelongsTo
    {
        return $this->belongsTo(TenantModule::class);
    }
}
