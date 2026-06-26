<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantUser extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'status',
        'profile',
        'invited_at',
        'activated_at',
        'suspended_at',
        'password_set_at',
        'password_must_be_changed',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'profile' => 'array',
            'invited_at' => 'immutable_datetime',
            'activated_at' => 'immutable_datetime',
            'suspended_at' => 'immutable_datetime',
            'password_set_at' => 'immutable_datetime',
            'password_must_be_changed' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->suspended_at === null;
    }

    public function role(): string
    {
        return $this->profile['role'] ?? 'member';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role(), $roles, true);
    }

    public function isTenantAdmin(): bool
    {
        return $this->hasRole('tenant_admin');
    }
}
