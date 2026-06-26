<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\User;
use App\Modules\GenericModuleDefinition;
use App\Modules\ModuleDefinitionRegistry;
use App\Tenancy\TenantDatabaseConfigurator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ModuleDefinitionRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_registered_module_uses_generic_definition(): void
    {
        $module = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
        ]);

        $definition = app(ModuleDefinitionRegistry::class)->forModule($module);

        $this->assertInstanceOf(GenericModuleDefinition::class, $definition);
        $this->assertSame('crm', $definition->key());
        $this->assertSame('CRM', $definition->name());
        $this->assertSame([], $definition->defaultSettings());
        $this->assertSame('Transaksi utama', $definition->transactionSections()[0]['title']);
        $this->assertSame('Belum ada transaksi pada modul ini.', $definition->transactionSections()[0]['empty']);
    }

    public function test_known_definition_defaults_are_merged_with_tenant_settings(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = Module::query()->create(['key' => 'hris', 'name' => 'HRIS', 'is_available' => true]);

        $this->actingAs($admin)
            ->put(route('central.tenants.modules.settings', [$tenant, $module]), [
                'settings_json' => '{"payroll_enabled":true}',
            ])
            ->assertRedirect();

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();

        $this->assertSame(50, $assignment->settings['max_employees']);
        $this->assertTrue($assignment->settings['payroll_enabled']);
    }

    public function test_generic_module_can_be_provisioned_without_code_definition(): void
    {
        $databaseRoot = database_path('testing-tenants-generic');
        $storageRoot = storage_path('framework/testing/generic-module-storage');
        config([
            'tenancy.local_database_root' => $databaseRoot,
            'tenancy.local_storage_root' => $storageRoot,
            'tenancy.allow_sqlite_tenant_databases' => true,
        ]);
        File::deleteDirectory($databaseRoot);
        File::deleteDirectory($storageRoot);

        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        $tenant->domains()->create([
            'host' => 'alpha.example.test',
            'is_primary' => true,
            'verified_at' => now(),
        ]);
        $module = Module::query()->create(['key' => 'crm', 'name' => 'CRM', 'is_available' => true]);

        try {
            $this->actingAs($admin)
                ->post(route('central.tenants.modules.provision', [$tenant, $module]))
                ->assertRedirect();

            $databasePath = TenantDatabaseConfigurator::sqlitePath($tenant->getKey(), 'crm');
            $this->assertFileExists($databasePath);

            config(['database.connections.generic_module_test' => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]]);

            $installation = DB::connection('generic_module_test')
                ->table('module_installations')
                ->where('tenant_id', $tenant->getKey())
                ->where('module_key', 'crm')
                ->first();

            $this->assertNotNull($installation);
            $this->assertSame('v3', $installation->schema_version);
            $schema = DB::connection('generic_module_test')->getSchemaBuilder();
            $this->assertTrue($schema->hasTable('module_transactions'));
            $this->assertTrue($schema->hasColumns('module_transactions', ['submitted_by', 'submitted_at', 'decided_by', 'decided_at']));
        } finally {
            DB::purge('generic_module_test');
            File::deleteDirectory($databaseRoot);
            File::deleteDirectory($storageRoot);
        }
    }
}
