<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $table = 'central_subscriptions';

    protected $fillable = [
        'tenant_id', 'billing_plan_id', 'status', 'pricing_mode', 'negotiated_price_cents',
        'flat_price_cents', 'contract_number', 'contract_starts_on', 'contract_ends_on',
        'started_on', 'trial_ends_on',
        'current_period_starts_on', 'current_period_ends_on', 'cancelled_on', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'started_on' => 'immutable_date',
            'trial_ends_on' => 'immutable_date',
            'current_period_starts_on' => 'immutable_date',
            'current_period_ends_on' => 'immutable_date',
            'cancelled_on' => 'immutable_date',
            'contract_starts_on' => 'immutable_date',
            'contract_ends_on' => 'immutable_date',
            'negotiated_price_cents' => 'integer',
            'flat_price_cents' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BillingPlan::class, 'billing_plan_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function basePriceCents(): int
    {
        return match ($this->pricing_mode) {
            'flat' => (int) ($this->flat_price_cents ?? 0),
            'negotiated' => (int) ($this->negotiated_price_cents ?? 0),
            default => (int) ($this->plan?->price_cents ?? 0),
        };
    }

    public function pricingLabel(): string
    {
        return match ($this->pricing_mode) {
            'flat' => 'Flat contract',
            'negotiated' => 'Harga nego',
            default => 'Harga package',
        };
    }
}
