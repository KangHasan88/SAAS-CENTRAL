<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'status', 'timezone', 'segment', 'billing_profile',
        'customer_type', 'tax_treatment', 'tax_identifier', 'billing_address', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'activated_at' => 'immutable_datetime',
            'suspended_at' => 'immutable_datetime',
        ];
    }

    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    public function moduleAssignments(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(TenantUser::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->suspended_at === null;
    }
}
