<?php

namespace App\Models\Central;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit logs are append-only.'));
        static::deleting(fn () => throw new \LogicException('Audit logs are append-only.'));
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeLabel(): string
    {
        return str_starts_with($this->event, 'tenant.') ? 'Tenant' : 'Central';
    }

    public function scopeBadgeClass(): string
    {
        return str_starts_with($this->event, 'tenant.') ? 'pending' : '';
    }

    public function actorLabel(): string
    {
        return $this->actor?->email
            ?? $this->new_values['tenant_user_email']
            ?? $this->new_values['email']
            ?? 'system';
    }

    public function actorMeta(): ?string
    {
        return $this->new_values['tenant_user_id'] ?? null;
    }
}
