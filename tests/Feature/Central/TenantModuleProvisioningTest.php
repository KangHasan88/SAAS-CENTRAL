<?php

namespace Tests\Feature\Central;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use App\Models\User;
use App\Services\Central\RemoteModuleProvisioningSigner;
use App\Tenancy\TenantDatabaseConfigurator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TenantModuleProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_provision_local_database_and_storage_before_enabling_module(): void
    {
        $databaseRoot = database_path('testing-tenants');
        $storageRoot = storage_path('framework/testing/provisioned-tenants');
        config([
            'tenancy.local_database_root' => $databaseRoot,
            'tenancy.local_storage_root' => $storageRoot,
            'tenancy.allow_sqlite_tenant_databases' => true,
        ]);
        File::deleteDirectory($databaseRoot);
        File::deleteDirectory($storageRoot);

        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create([
            'name' => 'Alpha',
            'slug' => 'alpha',
            'status' => 'pending',
        ]);
        $tenant->domains()->create([
            'host' => 'alpha.example.test',
            'is_primary' => true,
            'verified_at' => now(),
        ]);
        $module = Module::query()->create([
            'key' => 'hris',
            'name' => 'HRIS',
            'is_available' => true,
        ]);

        try {
            $this->actingAs($admin)
                ->post(route('central.tenants.modules.provision', [$tenant, $module]), ['_module_id' => $module->getKey()])
                ->assertRedirect()
                ->assertSessionHas('status_module_id', $module->getKey());

            $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();
            $databasePath = TenantDatabaseConfigurator::sqlitePath($tenant->getKey(), 'hris');

            $this->assertFileExists($databasePath);
            $this->assertDirectoryExists("{$storageRoot}/{$tenant->getKey()}/hris");
            $this->assertSame('sqlite', $assignment->databaseConnection()->firstOrFail()->driver);
            $this->assertTrue($assignment->storage()->firstOrFail()->isReady());
            $this->assertDatabaseHas('tenant_module_provisioning_operations', [
                'tenant_module_id' => $assignment->getKey(),
                'status' => 'succeeded',
                'initiated_by_user_id' => $admin->getKey(),
            ]);

            $this->actingAs($admin)
                ->put(route('central.tenants.modules.update', [$tenant, $module]), ['enabled' => true])
                ->assertRedirect();

            $this->assertTrue($assignment->fresh()->is_enabled);
        } finally {
            File::deleteDirectory($databaseRoot);
            File::deleteDirectory($storageRoot);
        }
    }

    public function test_module_cannot_be_provisioned_before_domain_is_verified(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true]);
        $module = Module::query()->create(['key' => 'hris', 'name' => 'HRIS', 'is_available' => true]);

        $this->actingAs($admin)
            ->from(route('central.tenants.show', $tenant))
            ->post(route('central.tenants.modules.provision', [$tenant, $module]), ['_module_id' => $module->getKey()])
            ->assertRedirect(route('central.tenants.show', $tenant))
            ->assertSessionHasErrors('module')
            ->assertSessionHasInput('_module_id', $module->getKey());

        $this->assertDatabaseMissing('tenant_modules', [
            'tenant_id' => $tenant->getKey(),
            'module_id' => $module->getKey(),
        ]);
        $this->assertDatabaseCount('tenant_module_provisioning_operations', 0);
    }

    public function test_remote_module_provisioning_prepares_signed_request_without_local_database(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'remote_health_path' => '/healthz',
            'remote_launch_path' => '/sso/launch',
        ]);

        $this->actingAs($admin)
            ->post(route('central.tenants.modules.provision', [$tenant, $module]), ['_module_id' => $module->getKey()])
            ->assertRedirect()
            ->assertSessionHas('status_module_id', $module->getKey())
            ->assertSessionHas('status', 'Remote provisioning request berhasil disiapkan.');

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();
        $operation = $assignment->provisioningOperations()->firstOrFail();

        $this->assertSame('pending_remote', $operation->status);
        $this->assertSame('remote', $operation->metadata['deployment_mode']);
        $this->assertTrue(app(RemoteModuleProvisioningSigner::class)->verify($operation->metadata['payload']));
        $this->assertSame('remote', $assignment->databaseConnection()->firstOrFail()->driver);
        $this->assertSame('https://crm-module.example.test', $assignment->databaseConnection()->firstOrFail()->host);
        $this->assertTrue($assignment->storage()->firstOrFail()->isReady());
    }

    public function test_remote_module_provisioning_callback_marks_operation_succeeded(): void
    {
        [$tenant, $module, $assignment, $operation] = $this->provisionRemoteModule();

        $callback = app(RemoteModuleProvisioningSigner::class)->signCallback([
            'tenant_id' => $tenant->getKey(),
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $module->key,
            'operation_id' => $operation->getKey(),
            'status' => 'succeeded',
            'message' => 'Remote DB and storage ready.',
            'remote_database_ref' => 'crm_tenant_alpha',
            'remote_storage_ref' => 's3://crm/alpha',
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-provisioning.callback'), $callback)
            ->assertOk()
            ->assertJson([
                'accepted' => true,
                'status' => 'succeeded',
                'operation_id' => $operation->getKey(),
            ]);

        $operation->refresh();
        $this->assertSame('succeeded', $operation->status);
        $this->assertSame('crm_tenant_alpha', $assignment->databaseConnection()->firstOrFail()->options['remote_database_ref']);
        $this->assertSame('s3://crm/alpha', $assignment->storage()->firstOrFail()->configuration['remote_storage_ref']);
        $this->assertTrue($assignment->storage()->firstOrFail()->isReady());
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.remote_module.provisioning_callback',
            'auditable_id' => $operation->getKey(),
        ]);
    }

    public function test_remote_module_provisioning_callback_is_idempotent_after_final_status(): void
    {
        [$tenant, $module, $assignment, $operation] = $this->provisionRemoteModule();

        $succeededCallback = app(RemoteModuleProvisioningSigner::class)->signCallback([
            'tenant_id' => $tenant->getKey(),
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $module->key,
            'operation_id' => $operation->getKey(),
            'status' => 'succeeded',
            'message' => 'Remote DB and storage ready.',
            'remote_database_ref' => 'crm_tenant_alpha',
            'remote_storage_ref' => 's3://crm/alpha',
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-provisioning.callback'), $succeededCallback)
            ->assertOk()
            ->assertJson(['accepted' => true, 'status' => 'succeeded']);

        $this->postJson(route('module-provisioning.callback'), $succeededCallback)
            ->assertOk()
            ->assertJson([
                'accepted' => true,
                'status' => 'succeeded',
                'message' => 'Remote provisioning operation already finalized.',
            ]);

        $failedCallback = app(RemoteModuleProvisioningSigner::class)->signCallback([
            'tenant_id' => $tenant->getKey(),
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $module->key,
            'operation_id' => $operation->getKey(),
            'status' => 'failed',
            'message' => 'Late conflicting failure.',
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-provisioning.callback'), $failedCallback)
            ->assertStatus(409)
            ->assertJson([
                'accepted' => false,
                'status' => 'succeeded',
                'message' => 'Remote provisioning operation already finalized.',
            ]);

        $this->assertSame('succeeded', $operation->fresh()->status);
        $this->assertSame(1, DB::table('audit_logs')
            ->where('event', 'central.remote_module.provisioning_callback')
            ->where('auditable_id', $operation->getKey())
            ->count());
    }

    public function test_remote_module_provisioning_callback_rejects_tampering(): void
    {
        [$tenant, $module, $assignment, $operation] = $this->provisionRemoteModule();

        $callback = app(RemoteModuleProvisioningSigner::class)->signCallback([
            'tenant_id' => $tenant->getKey(),
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $module->key,
            'operation_id' => $operation->getKey(),
            'status' => 'succeeded',
            'message' => 'Remote DB and storage ready.',
            'remote_database_ref' => 'crm_tenant_alpha',
            'remote_storage_ref' => 's3://crm/alpha',
            'expires' => now()->addMinute()->getTimestamp(),
        ]);
        $callback['status'] = 'failed';

        $this->postJson(route('module-provisioning.callback'), $callback)
            ->assertForbidden()
            ->assertJson(['accepted' => false]);

        $this->assertSame('pending_remote', $operation->fresh()->status);
    }

    public function test_remote_module_provisioning_callback_marks_failure(): void
    {
        [$tenant, $module, $assignment, $operation] = $this->provisionRemoteModule();

        $callback = app(RemoteModuleProvisioningSigner::class)->signCallback([
            'tenant_id' => $tenant->getKey(),
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $module->key,
            'operation_id' => $operation->getKey(),
            'status' => 'failed',
            'message' => 'Remote database creation failed.',
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-provisioning.callback'), $callback)
            ->assertOk()
            ->assertJson(['accepted' => true, 'status' => 'failed']);

        $this->assertSame('failed', $operation->fresh()->status);
        $this->assertSame('failed', $assignment->storage()->firstOrFail()->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.remote_module.provisioning_callback',
            'auditable_id' => $operation->getKey(),
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'tenant_id' => $tenant->getKey(),
            'category' => 'provisioning',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => "Provisioning {$module->name} failed",
            'message' => 'Remote database creation failed.',
        ]);
    }

    public function test_remote_module_pending_operation_can_be_retried(): void
    {
        [$tenant, $module, $assignment, $operation] = $this->provisionRemoteModule();

        $this->post(route('central.tenants.modules.provision.retry', [$tenant, $module, $operation]), [
            '_module_id' => $module->getKey(),
        ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Retry remote provisioning berhasil disiapkan.')
            ->assertSessionHas('status_module_id', $module->getKey());

        $operation->refresh();
        $latestOperation = $assignment->provisioningOperations()->firstOrFail();

        $this->assertSame('failed', $operation->status);
        $this->assertNotSame($operation->getKey(), $latestOperation->getKey());
        $this->assertSame('pending_remote', $latestOperation->status);
        $this->assertTrue(app(RemoteModuleProvisioningSigner::class)->verify($latestOperation->metadata['payload']));
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.remote_module.provisioning_retry',
            'auditable_id' => $operation->getKey(),
        ]);
    }

    public function test_remote_module_pending_operation_can_be_dead_lettered(): void
    {
        [$tenant, $module, $assignment, $operation] = $this->provisionRemoteModule();

        $this->post(route('central.tenants.modules.provision.fail', [$tenant, $module, $operation]), [
            '_module_id' => $module->getKey(),
            'message' => 'Remote callback timed out.',
        ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Remote provisioning ditandai failed untuk ditindaklanjuti.')
            ->assertSessionHas('status_module_id', $module->getKey());

        $this->assertSame('failed', $operation->fresh()->status);
        $this->assertSame('failed', $assignment->storage()->firstOrFail()->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'central.remote_module.provisioning_dead_lettered',
            'auditable_id' => $operation->getKey(),
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'tenant_id' => $tenant->getKey(),
            'category' => 'provisioning',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => "Provisioning {$module->name} failed",
            'message' => 'Remote callback timed out.',
        ]);
    }

    public function test_koperasi_provisioning_installs_core_tenant_module_schema(): void
    {
        $databaseRoot = database_path('testing-tenants-koperasi');
        $storageRoot = storage_path('framework/testing/provisioned-koperasi');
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
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create(['key' => 'koperasi', 'name' => 'Koperasi', 'is_available' => true]);

        try {
            $this->actingAs($admin)
                ->post(route('central.tenants.modules.provision', [$tenant, $module]), ['_module_id' => $module->getKey()])
                ->assertRedirect()
                ->assertSessionHas('status_module_id', $module->getKey());

            $databasePath = TenantDatabaseConfigurator::sqlitePath($tenant->getKey(), 'koperasi');
            $this->assertFileExists($databasePath);

            config(['database.connections.koperasi_schema_test' => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]]);

            foreach ([
                'module_installations',
                'cooperative_profiles',
                'members',
                'products',
                'purchases',
                'sales',
                'stock_balances',
                'savings_accounts',
                'savings_transactions',
                'loans',
                'loan_installments',
                'shu_periods',
                'settings',
            ] as $table) {
                $this->assertTrue(DB::connection('koperasi_schema_test')->getSchemaBuilder()->hasTable($table), "Missing table [{$table}].");
            }
        } finally {
            DB::purge('koperasi_schema_test');
            File::deleteDirectory($databaseRoot);
            File::deleteDirectory($storageRoot);
        }
    }

    private function provisionRemoteModule(): array
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'pending']);
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $module = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'remote_health_path' => '/healthz',
            'remote_launch_path' => '/sso/launch',
        ]);

        $this->actingAs($admin)
            ->post(route('central.tenants.modules.provision', [$tenant, $module]), ['_module_id' => $module->getKey()])
            ->assertRedirect();

        $assignment = TenantModule::query()->whereBelongsTo($tenant)->whereBelongsTo($module)->firstOrFail();
        $operation = $assignment->provisioningOperations()->firstOrFail();

        return [$tenant, $module, $assignment, $operation];
    }
}
