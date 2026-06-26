<?php

namespace Database\Seeders;

use App\Models\Central\Module;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CentralFinanceSeeder::class);

        foreach ([
            ['key' => 'hris', 'name' => 'HRIS', 'deployment_mode' => 'embedded', 'sort_order' => 10],
            ['key' => 'dms', 'name' => 'Distribution Management', 'deployment_mode' => 'embedded', 'sort_order' => 20],
            ['key' => 'koperasi', 'name' => 'Koperasi', 'deployment_mode' => 'embedded', 'sort_order' => 30],
        ] as $module) {
            Module::query()->updateOrCreate(
                ['key' => $module['key']],
                $module + ['is_available' => true],
            );
        }
    }
}
