<?php

namespace Tests\Feature\Console;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CentralDatabaseMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dry_runs_then_copies_into_empty_target_with_exact_confirmation(): void
    {
        $targetPath = database_path('testing-central-migration/target.sqlite');
        File::deleteDirectory(dirname($targetPath));
        File::ensureDirectoryExists(dirname($targetPath));
        touch($targetPath);

        config(['database.connections.central_migration_test' => [
            'driver' => 'sqlite',
            'database' => $targetPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        $tenant = Tenant::query()->create([
            'name' => 'Migration Tenant',
            'slug' => 'migration-tenant',
            'status' => 'pending',
            'timezone' => 'Asia/Jakarta',
        ]);
        Module::query()->create(['key' => 'migration-module', 'name' => 'Migration Module', 'is_available' => true]);

        try {
            $this->assertSame(0, Artisan::call('migrate', [
                '--database' => 'central_migration_test',
                '--force' => true,
            ]));

            $this->artisan('saas:central-migrate', ['target' => 'central_migration_test'])
                ->expectsOutputToContain('Dry-run passed. Target is empty; no data was written.')
                ->assertSuccessful();
            $this->assertSame(0, DB::connection('central_migration_test')->table('tenants')->count());

            $this->artisan('saas:central-migrate', [
                'target' => 'central_migration_test',
                '--execute' => true,
                '--confirm' => 'wrong-database',
            ])->expectsOutputToContain('Confirmation must exactly match')->assertFailed();

            $this->artisan('saas:central-migrate', [
                'target' => 'central_migration_test',
                '--execute' => true,
                '--confirm' => $targetPath,
            ])->expectsOutputToContain('Central data migration completed and row counts match.')
                ->assertSuccessful();

            $copiedTenant = DB::connection('central_migration_test')->table('tenants')->where('id', $tenant->getKey())->first();
            $this->assertNotNull($copiedTenant);
            $this->assertSame('Migration Tenant', $copiedTenant->name);

            $this->artisan('saas:central-migrate', [
                'target' => 'central_migration_test',
                '--execute' => true,
                '--confirm' => $targetPath,
            ])->expectsOutputToContain('Target is not empty')->assertFailed();
            $this->assertSame(1, DB::connection('central_migration_test')->table('tenants')->count());
        } finally {
            DB::purge('central_migration_test');
            File::deleteDirectory(dirname($targetPath));
        }
    }
}
