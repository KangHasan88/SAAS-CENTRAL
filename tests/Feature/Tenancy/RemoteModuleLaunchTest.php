<?php

namespace Tests\Feature\Tenancy;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Services\Central\TenantUserManager;
use App\Services\Tenant\RemoteModuleLaunchSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemoteModuleLaunchTest extends TestCase
{
    use RefreshDatabase;

    public function test_remote_module_launch_signature_can_be_verified(): void
    {
        [$tenant, $assignment, $tenantUser] = $this->remoteAssignment();

        $query = app(RemoteModuleLaunchSigner::class)->signedQuery($assignment, $tenantUser);
        parse_str($query, $payload);

        $this->withHeader('X-Request-Id', 'req-remote-verify-001')
            ->postJson(route('module-launch.verify'), $payload)
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'tenant_id' => $tenant->getKey(),
                'tenant_module_id' => $assignment->getKey(),
                'module_key' => 'crm',
                'tenant_user_id' => $tenantUser->getKey(),
                'tenant_user_role' => 'member',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.remote_module.verified',
            'auditable_id' => $assignment->getKey(),
            'request_id' => 'req-remote-verify-001',
        ]);
    }

    public function test_remote_module_launch_signature_rejects_tampering(): void
    {
        [, $assignment, $tenantUser] = $this->remoteAssignment();

        $query = app(RemoteModuleLaunchSigner::class)->signedQuery($assignment, $tenantUser);
        parse_str($query, $payload);
        $payload['module_key'] = 'billing';

        $this->postJson(route('module-launch.verify'), $payload)
            ->assertForbidden()
            ->assertJson(['valid' => false]);
    }

    public function test_remote_module_launch_signature_rejects_expired_payload(): void
    {
        [, $assignment, $tenantUser] = $this->remoteAssignment();

        $payload = app(RemoteModuleLaunchSigner::class)->sign([
            'tenant_id' => $assignment->tenant_id,
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => 'crm',
            'tenant_user_id' => $tenantUser->getKey(),
            'tenant_user_role' => $tenantUser->role(),
            'expires' => now()->subMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-launch.verify'), $payload)
            ->assertForbidden()
            ->assertJson(['valid' => false]);
    }

    public function test_remote_module_launch_verify_rejects_inactive_tenant_user(): void
    {
        [, $assignment, $tenantUser] = $this->remoteAssignment();
        $tenantUser->forceFill(['status' => 'suspended', 'suspended_at' => now()])->save();

        $payload = app(RemoteModuleLaunchSigner::class)->sign([
            'tenant_id' => $assignment->tenant_id,
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => 'crm',
            'tenant_user_id' => $tenantUser->getKey(),
            'tenant_user_role' => $tenantUser->role(),
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-launch.verify'), $payload)
            ->assertForbidden()
            ->assertJson(['valid' => false]);
    }

    public function test_remote_module_launch_verify_rejects_role_mismatch(): void
    {
        [, $assignment, $tenantUser] = $this->remoteAssignment();

        $payload = app(RemoteModuleLaunchSigner::class)->sign([
            'tenant_id' => $assignment->tenant_id,
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => 'crm',
            'tenant_user_id' => $tenantUser->getKey(),
            'tenant_user_role' => 'tenant_admin',
            'expires' => now()->addMinute()->getTimestamp(),
        ]);

        $this->postJson(route('module-launch.verify'), $payload)
            ->assertForbidden()
            ->assertJson(['valid' => false]);
    }

    private function remoteAssignment(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));
        $tenantUser->forceFill(['password_must_be_changed' => false])->save();
        $module = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
        ]);
        $assignment = $tenant->moduleAssignments()->create([
            'module_id' => $module->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        return [$tenant, $assignment->load('module'), $tenantUser];
    }
}
