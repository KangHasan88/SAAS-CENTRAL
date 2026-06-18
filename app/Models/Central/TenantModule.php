<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TenantModule extends Model
{
    protected $fillable = [
        'tenant_id', 'module_id', 'is_enabled', 'enabled_at', 'disabled_at',
        'expires_at', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'enabled_at' => 'immutable_datetime',
            'disabled_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'settings' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function databaseConnection(): HasOne
    {
        return $this->hasOne(TenantModuleDatabase::class);
    }

    public function storage(): HasOne
    {
        return $this->hasOne(TenantModuleStorage::class);
    }

    public function provisioningOperations(): HasMany
    {
        return $this->hasMany(TenantModuleProvisioningOperation::class)->latest('started_at');
    }

    public function grantsAccess(): bool
    {
        return $this->is_enabled
            && $this->enabled_at !== null
            && $this->disabled_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
