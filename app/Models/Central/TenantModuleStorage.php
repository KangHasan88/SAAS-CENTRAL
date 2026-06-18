<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantModuleStorage extends Model
{
    protected $fillable = [
        'tenant_module_id', 'driver', 'status', 'quota_bytes', 'used_bytes',
        'configuration', 'provisioned_at', 'last_verified_at',
    ];

    protected $hidden = ['configuration'];

    protected function casts(): array
    {
        return [
            'configuration' => 'encrypted:array',
            'provisioned_at' => 'immutable_datetime',
            'last_verified_at' => 'immutable_datetime',
        ];
    }

    public function tenantModule(): BelongsTo
    {
        return $this->belongsTo(TenantModule::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready' && $this->provisioned_at !== null;
    }
}
