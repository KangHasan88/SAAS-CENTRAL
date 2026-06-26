<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Module extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
        'deployment_mode',
        'remote_base_url',
        'remote_health_path',
        'remote_launch_path',
        'manifest',
        'remote_health_status',
        'remote_health_checked_at',
        'remote_health_message',
        'is_available',
        'sort_order',
        'pricing_model',
        'default_price_cents',
        'default_price_currency',
        'pricing_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'manifest' => 'array',
            'remote_health_checked_at' => 'immutable_datetime',
            'default_price_cents' => 'integer',
        ];
    }

    public function tenantAssignments(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }

    public function isRemote(): bool
    {
        return $this->deployment_mode === 'remote';
    }

    public function launchUrl(): ?string
    {
        if (! $this->isRemote() || blank($this->remote_base_url)) {
            return null;
        }

        return rtrim($this->remote_base_url, '/').'/'.ltrim($this->remote_launch_path ?: '/sso/launch', '/');
    }

    public function healthUrl(): ?string
    {
        if (! $this->isRemote() || blank($this->remote_base_url)) {
            return null;
        }

        return rtrim($this->remote_base_url, '/').'/'.ltrim($this->remote_health_path ?: '/health', '/');
    }

    public function remoteHealthBadgeClass(): string
    {
        return match ($this->remote_health_status) {
            'healthy' => 'ready',
            'degraded' => 'pending',
            'down' => 'missing',
            default => 'pending',
        };
    }

    public function remoteHealthLabel(): string
    {
        return match ($this->remote_health_status) {
            'healthy' => 'Healthy',
            'degraded' => 'Degraded',
            'down' => 'Down',
            default => 'Unknown',
        };
    }

    public function featureCatalog(): array
    {
        $features = $this->manifest['features'] ?? [];

        if (! is_array($features)) {
            return [];
        }

        return collect($features)
            ->map(fn (mixed $feature): ?array => $this->normalizeFeature($feature))
            ->filter()
            ->keyBy('key')
            ->values()
            ->all();
    }

    public function featureKeys(): array
    {
        return collect($this->featureCatalog())->pluck('key')->all();
    }

    public function formattedDefaultPrice(): string
    {
        return money_idr($this->default_price_cents);
    }

    private function normalizeFeature(mixed $feature): ?array
    {
        if (is_string($feature)) {
            $key = Str::slug($feature, '_');

            return $key !== '' ? [
                'key' => $key,
                'label' => Str::headline($feature),
                'description' => 'Feature dapat diaktifkan/nonaktifkan per tenant.',
                'default_enabled' => false,
            ] : null;
        }

        if (! is_array($feature)) {
            return null;
        }

        $key = Str::slug((string) ($feature['key'] ?? $feature['name'] ?? $feature['label'] ?? ''), '_');

        if ($key === '') {
            return null;
        }

        return [
            'key' => $key,
            'label' => (string) ($feature['label'] ?? Str::headline($key)),
            'description' => (string) ($feature['description'] ?? 'Feature dapat diaktifkan/nonaktifkan per tenant.'),
            'default_enabled' => (bool) ($feature['default'] ?? $feature['default_enabled'] ?? false),
        ];
    }
}
