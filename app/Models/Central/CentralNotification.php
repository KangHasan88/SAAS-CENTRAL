<?php

namespace App\Models\Central;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CentralNotification extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'recipient_user_id', 'category', 'severity', 'status',
        'title', 'message', 'action_label', 'action_url', 'payload', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'read_at' => 'immutable_datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function markAsRead(): void
    {
        if ($this->status === 'read') {
            return;
        }

        $this->forceFill([
            'status' => 'read',
            'read_at' => now(),
        ])->save();
    }

    public function severityBadgeClass(): string
    {
        return match ($this->severity) {
            'success' => 'ready',
            'warning' => 'pending',
            'critical' => 'missing',
            default => '',
        };
    }
}
