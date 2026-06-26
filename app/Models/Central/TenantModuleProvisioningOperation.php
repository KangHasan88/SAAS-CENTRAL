<?php

namespace App\Models\Central;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantModuleProvisioningOperation extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_module_id', 'initiated_by_user_id', 'status', 'message', 'metadata', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    public function tenantModule(): BelongsTo
    {
        return $this->belongsTo(TenantModule::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
    }
}
