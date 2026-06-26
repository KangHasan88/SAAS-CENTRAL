<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TenantModule extends Model
{
    protected $fillable = [
        'tenant_id', 'module_id', 'is_enabled', 'enabled_at', 'disabled_at',
        'expires_at', 'settings', 'pricing_mode', 'negotiated_price_cents',
        'price_currency', 'pricing_notes', 'commissioning_price_cents',
        'monthly_price_cents', 'commissioning_billing_status',
        'monthly_billing_starts_on', 'last_monthly_billed_on',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'enabled_at' => 'immutable_datetime',
            'disabled_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'settings' => 'array',
            'negotiated_price_cents' => 'integer',
            'commissioning_price_cents' => 'integer',
            'monthly_price_cents' => 'integer',
            'monthly_billing_starts_on' => 'immutable_date',
            'last_monthly_billed_on' => 'immutable_date',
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
        return $this->hasMany(TenantModuleProvisioningOperation::class)
            ->orderByDesc('started_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeForTenant(Builder $query, Tenant|string $tenant): Builder
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;

        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForAvailableModule(Builder $query, Module|string|int $module): Builder
    {
        return $query->whereHas('module', function (Builder $query) use ($module): void {
            $query->where('is_available', true);

            if ($module instanceof Module) {
                $query->whereKey($module->getKey());
            } elseif (is_int($module) || ctype_digit((string) $module)) {
                $query->whereKey((int) $module);
            } else {
                $query->where('key', $module);
            }
        });
    }

    public function scopeGranted(Builder $query): Builder
    {
        return $query
            ->where('is_enabled', true)
            ->whereNotNull('enabled_at')
            ->whereNull('disabled_at')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeReady(Builder $query): Builder
    {
        return $query
            ->whereHas('databaseConnection', fn (Builder $query) => $query->whereNotNull('provisioned_at'))
            ->whereHas('storage', fn (Builder $query) => $query->where('status', 'ready')->whereNotNull('provisioned_at'));
    }

    public function grantsAccess(): bool
    {
        return $this->is_enabled
            && $this->enabled_at !== null
            && $this->disabled_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function provisioningSucceeded(): bool
    {
        return $this->provisioningOperations()
            ->where('status', 'succeeded')
            ->exists();
    }

    public function billablePriceCents(): int
    {
        if ($this->monthly_price_cents !== null) {
            return (int) $this->monthly_price_cents;
        }

        return match ($this->pricing_mode) {
            'free' => 0,
            'negotiated' => (int) ($this->negotiated_price_cents ?? 0),
            default => (int) ($this->module?->default_price_cents ?? 0),
        };
    }

    public function pricingLabel(): string
    {
        return match ($this->pricing_mode) {
            'free' => 'Free',
            'negotiated' => 'Nego',
            default => 'Default',
        };
    }
}
