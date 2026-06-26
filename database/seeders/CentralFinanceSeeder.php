<?php

namespace Database\Seeders;

use App\Models\Central\BillingPlan;
use App\Models\Central\ChartAccount;
use Illuminate\Database\Seeder;

class CentralFinanceSeeder extends Seeder
{
    public function run(): void
    {
        BillingPlan::query()
            ->whereIn('code', ['starter', 'growth'])
            ->update(['is_active' => false]);

        foreach ($this->plans() as $plan) {
            BillingPlan::query()->updateOrCreate(['code' => $plan['code']], $plan);
        }

        foreach ($this->accounts() as $account) {
            ChartAccount::query()->updateOrCreate(['code' => $account['code']], $account);
        }
    }

    private function plans(): array
    {
        return [
            [
                'code' => 'umkm',
                'name' => 'UMKM Assisted Digitalization',
                'billing_cycle' => 'monthly',
                'price_cents' => 0,
                'currency' => 'IDR',
                'is_active' => true,
                'features' => ['assisted_onboarding', 'pay_as_able', 'module_based_pricing', 'commissioning_flexible'],
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise Standard',
                'billing_cycle' => 'monthly',
                'price_cents' => 0,
                'currency' => 'IDR',
                'is_active' => true,
                'features' => ['custom_contract', 'sla_ready', 'module_based_pricing', 'remote_module_ready'],
            ],
        ];
    }

    private function accounts(): array
    {
        return [
            ['code' => '1100', 'name' => 'Cash in Bank', 'type' => 'asset', 'is_active' => true],
            ['code' => '1200', 'name' => 'Accounts Receivable', 'type' => 'asset', 'is_active' => true],
            ['code' => '1210', 'name' => 'PPh 23 Prepaid Tax', 'type' => 'asset', 'is_active' => true],
            ['code' => '2100', 'name' => 'Tax Payable', 'type' => 'liability', 'is_active' => true],
            ['code' => '4100', 'name' => 'Subscription Revenue', 'type' => 'revenue', 'is_active' => true],
            ['code' => '4200', 'name' => 'Module Add-on Revenue', 'type' => 'revenue', 'is_active' => true],
            ['code' => '5100', 'name' => 'Platform Operating Expense', 'type' => 'expense', 'is_active' => true],
        ];
    }
}
