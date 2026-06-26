<?php

namespace App\Services\Central;

use App\Models\Central\CentralSetting;
use Illuminate\Support\Facades\Cache;

class CentralSettings
{
    public const CACHE_KEY = 'central.settings.billing';

    public function billing(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $stored = CentralSetting::query()
                ->where('key', 'billing')
                ->first()
                ?->value;

            return array_replace_recursive($this->defaults(), is_array($stored) ? $stored : []);
        });
    }

    public function updateBilling(array $value): array
    {
        CentralSetting::query()->updateOrCreate(
            ['key' => 'billing'],
            ['value' => array_replace_recursive($this->defaults(), $value)],
        );

        Cache::forget(self::CACHE_KEY);

        return $this->billing();
    }

    public function legalEntity(): array
    {
        return $this->billing()['legal_entity'];
    }

    public function tax(): array
    {
        return $this->billing()['tax'];
    }

    public function invoice(): array
    {
        return $this->billing()['invoice'];
    }

    public function bankAccount(): array
    {
        return $this->billing()['bank_account'];
    }

    public function platform(): array
    {
        return $this->billing()['platform'];
    }

    private function defaults(): array
    {
        return [
            'legal_entity' => config('billing.legal_entity', []),
            'tax' => config('billing.tax', []),
            'invoice' => config('billing.invoice', []),
            'bank_account' => config('billing.bank_account', []),
            'platform' => config('billing.platform', []),
        ];
    }
}
