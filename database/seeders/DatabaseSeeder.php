<?php

namespace Database\Seeders;

use App\Models\Central\Module;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['key' => 'hris', 'name' => 'HRIS', 'sort_order' => 10],
            ['key' => 'dms', 'name' => 'Document Management', 'sort_order' => 20],
            ['key' => 'koperasi', 'name' => 'Koperasi', 'sort_order' => 30],
        ] as $module) {
            Module::query()->updateOrCreate(
                ['key' => $module['key']],
                $module + ['is_available' => true],
            );
        }
    }
}
