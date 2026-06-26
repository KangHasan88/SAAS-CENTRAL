<?php

namespace Tests\Feature\Central;

use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
use App\Services\Central\AuditLogger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_admin_can_view_and_filter_audit_logs(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create([
            'name' => 'PT Alpha',
            'slug' => 'pt-alpha',
            'status' => 'pending',
        ]);

        AuditLog::query()->create([
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.tenant.created',
            'auditable_type' => $tenant->getMorphClass(),
            'auditable_id' => $tenant->getKey(),
            'new_values' => ['status' => 'pending'],
            'request_id' => 'req-alpha-001',
            'ip_address' => '10.0.0.10',
        ]);
        AuditLog::query()->create([
            'event' => 'central.module.created',
            'auditable_type' => 'module',
            'auditable_id' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('central.audit-logs.index', ['tenant_id' => $tenant->getKey(), 'q' => 'req-alpha']))
            ->assertOk()
            ->assertViewHas('logs', function ($logs) use ($tenant): bool {
                return $logs->count() === 1
                    && $logs->first()->tenant_id === $tenant->getKey()
                    && $logs->first()->event === 'central.tenant.created';
            })
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 2
                && $summary['central'] === 2
                && $summary['tenant'] === 0
                && $summary['today'] === 2)
            ->assertSee('Audit log tersimpan')
            ->assertSee('Aktivitas platform')
            ->assertSee('Aktivitas tenant/user')
            ->assertSee('Event tercatat hari ini')
            ->assertSee('req-alpha-001')
            ->assertSee('central.tenant.created')
            ->assertSee('PT Alpha');
    }

    public function test_audit_log_per_page_filter_is_guarded(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        AuditLog::query()->create([
            'event' => 'central.test.pagination',
            'auditable_type' => 'test',
            'auditable_id' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('central.audit-logs.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->perPage() === 50)
            ->assertSee('50 log');

        $this->actingAs($admin)
            ->get(route('central.audit-logs.index', ['per_page' => 500]))
            ->assertSessionHasErrors('per_page');
    }

    public function test_audit_log_can_search_by_actor_email(): void
    {
        $admin = User::factory()->create(['email' => 'superadmin@example.test']);
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $other = User::factory()->create(['email' => 'operator@example.test']);
        $tenant = Tenant::query()->create([
            'name' => 'PT Beta',
            'slug' => 'pt-beta',
            'status' => 'active',
        ]);

        AuditLog::query()->create([
            'tenant_id' => $tenant->getKey(),
            'actor_user_id' => $other->getKey(),
            'event' => 'central.module.enabled',
            'auditable_type' => $tenant->getMorphClass(),
            'auditable_id' => $tenant->getKey(),
        ]);
        AuditLog::query()->create([
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.module.created',
            'auditable_type' => 'module',
            'auditable_id' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('central.audit-logs.index', ['q' => 'operator@example.test']))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 1 && $logs->first()->event === 'central.module.enabled')
            ->assertSee('central.module.enabled');
    }

    public function test_audit_log_can_filter_tenant_scope_and_search_tenant_actor(): void
    {
        $admin = User::factory()->create(['email' => 'superadmin@example.test']);
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create([
            'name' => 'PT Tenant Audit',
            'slug' => 'pt-tenant-audit',
            'status' => 'active',
        ]);

        AuditLog::query()->create([
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.auth.login',
            'auditable_type' => 'tenant_user',
            'auditable_id' => '019edb20-f601-7033-afc1-9f59c3636296',
            'new_values' => [
                'tenant_user_id' => '019edb20-f601-7033-afc1-9f59c3636296',
                'email' => 'tenant-admin@example.test',
            ],
        ]);
        $tenantLog = AuditLog::query()->where('event', 'tenant.auth.login')->firstOrFail();
        $this->assertSame('Tenant', $tenantLog->scopeLabel());
        $this->assertSame('tenant-admin@example.test', $tenantLog->actorLabel());
        $this->assertSame('019edb20-f601-7033-afc1-9f59c3636296', $tenantLog->actorMeta());

        AuditLog::query()->create([
            'actor_user_id' => $admin->getKey(),
            'event' => 'central.module.created',
            'auditable_type' => 'module',
            'auditable_id' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('central.audit-logs.index', [
                'scope' => 'tenant',
                'q' => 'tenant-admin@example.test',
            ]))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 1 && $logs->first()->event === 'tenant.auth.login')
            ->assertSee('tenant.auth.login')
            ->assertSee('Tenant')
            ->assertSee('tenant-admin@example.test');
    }

    public function test_audit_logger_redacts_nested_sensitive_values(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);

        $this->actingAs($admin);

        $log = app(AuditLogger::class)->record(
            'central.test.redaction',
            $tenant,
            newValues: [
                'safe' => 'visible',
                'signature' => 'top-secret',
                'remote_database_ref' => 'tenant_db_reference',
                'nested' => [
                    'signature' => 'nested-secret',
                    'password' => 'secret',
                    'remote_storage_ref' => 'tenant_storage_reference',
                    'status' => 'ok',
                ],
            ],
            tenant: $tenant,
        );

        $this->assertSame('visible', $log->new_values['safe']);
        $this->assertSame('ok', $log->new_values['nested']['status']);
        $this->assertArrayNotHasKey('signature', $log->new_values);
        $this->assertArrayNotHasKey('remote_database_ref', $log->new_values);
        $this->assertArrayNotHasKey('signature', $log->new_values['nested']);
        $this->assertArrayNotHasKey('password', $log->new_values['nested']);
        $this->assertArrayNotHasKey('remote_storage_ref', $log->new_values['nested']);
    }

    public function test_audit_log_export_respects_filters_and_neutralizes_csv_formulas(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();
        $tenant = Tenant::query()->create(['name' => '=Formula Tenant', 'slug' => 'formula-tenant', 'status' => 'active']);

        AuditLog::query()->create([
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.auth.login',
            'auditable_type' => 'tenant_user',
            'auditable_id' => 'user-1',
            'created_at' => now()->subDay(),
        ]);
        AuditLog::query()->create([
            'event' => 'central.module.created',
            'auditable_type' => 'module',
            'auditable_id' => 1,
            'created_at' => now()->subDays(10),
        ]);

        $response = $this->actingAs($admin)->get(route('central.audit-logs.export', [
            'scope' => 'tenant',
            'date_from' => now()->subDays(2)->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
        ]));

        $response->assertOk()->assertDownload();
        $content = $response->streamedContent();

        $this->assertStringContainsString('tenant.auth.login', $content);
        $this->assertStringContainsString("'=Formula Tenant", $content);
        $this->assertStringNotContainsString('central.module.created', $content);
    }

    public function test_audit_log_model_rejects_update_and_delete(): void
    {
        $log = AuditLog::query()->create([
            'event' => 'central.test.append_only',
            'auditable_type' => 'test',
            'auditable_id' => 1,
        ]);

        try {
            $log->forceFill(['event' => 'changed'])->save();
            $this->fail('Audit update should have been rejected.');
        } catch (\LogicException $exception) {
            $this->assertSame('Audit logs are append-only.', $exception->getMessage());
        }

        $this->expectException(\LogicException::class);
        $log->delete();
    }
}
