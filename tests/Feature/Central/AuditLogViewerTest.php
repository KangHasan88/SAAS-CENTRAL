<?php

namespace Tests\Feature\Central;

use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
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
        ]);
        AuditLog::query()->create([
            'event' => 'central.module.created',
            'auditable_type' => 'module',
            'auditable_id' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('central.audit-logs.index', ['tenant_id' => $tenant->getKey()]))
            ->assertOk()
            ->assertViewHas('logs', function ($logs) use ($tenant): bool {
                return $logs->count() === 1
                    && $logs->first()->tenant_id === $tenant->getKey()
                    && $logs->first()->event === 'central.tenant.created';
            })
            ->assertSee('central.tenant.created')
            ->assertSee('PT Alpha');
    }
}
