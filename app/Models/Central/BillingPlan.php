<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPlan extends Model
{
    protected $table = 'central_billing_plans';

    protected $fillable = [
        'code', 'name', 'billing_cycle', 'price_cents', 'currency', 'is_active', 'features',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'is_active' => 'boolean',
            'features' => 'array',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'billing_plan_id');
    }

    public function formattedPrice(): string
    {
        return money_idr($this->price_cents);
    }
}
