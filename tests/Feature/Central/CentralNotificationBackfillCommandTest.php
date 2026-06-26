<?php

namespace Tests\Feature\Central;

use App\Models\Central\CentralNotification;
use App\Models\Central\Invoice;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleProvisioningOperation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralNotificationBackfillCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_reports_candidates_without_writing_notifications(): void
    {
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'Document Management',
            'deployment_mode' => 'remote',
            'remote_health_status' => 'down',
            'is_available' => true,
        ]);

        $this->artisan('central:notifications-backfill --dry-run')
            ->expectsOutput('Would create: Remote module Document Management down')
            ->expectsOutput('DRY RUN: 1 notification(s) prepared, 0 skipped.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('central_notifications', 0);
        $this->assertSame('dms', $module->fresh()->key);
    }

    public function test_backfill_creates_operational_notifications_once(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'PT Demo Nusantara',
            'slug' => 'demo-nusantara',
            'status' => 'active',
        ]);
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'Document Management',
            'deployment_mode' => 'remote',
            'remote_health_status' => 'down',
            'remote_health_message' => 'Service tidak merespons.',
            'is_available' => true,
        ]);
        $tenantModule = $tenant->moduleAssignments()->create([
            'module_id' => $module->getKey(),
            'settings' => [],
        ]);
        $operation = TenantModuleProvisioningOperation::query()->create([
            'tenant_module_id' => $tenantModule->getKey(),
            'status' => 'failed',
            'message' => 'Database gagal dibuat.',
            'started_at' => now()->subMinutes(5),
            'finished_at' => now()->subMinute(),
        ]);
        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->getKey(),
            'number' => 'INV-OVERDUE',
            'status' => 'overdue',
            'issued_on' => now()->subDays(20)->toDateString(),
            'due_on' => now()->subDays(5)->toDateString(),
            'subtotal_cents' => 450000,
            'total_cents' => 450000,
            'paid_cents' => 0,
            'currency' => 'IDR',
        ]);

        $this->artisan('central:notifications-backfill')
            ->expectsOutput('DONE: 3 notification(s) prepared, 0 skipped.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('central_notifications', [
            'category' => 'remote_health',
            'severity' => 'critical',
            'title' => 'Remote module Document Management down',
            'notifiable_type' => $module->getMorphClass(),
            'notifiable_id' => (string) $module->getKey(),
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'tenant_id' => $tenant->getKey(),
            'category' => 'provisioning',
            'title' => 'Provisioning Document Management failed',
            'notifiable_type' => $operation->getMorphClass(),
            'notifiable_id' => (string) $operation->getKey(),
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'tenant_id' => $tenant->getKey(),
            'category' => 'billing',
            'title' => 'Invoice INV-OVERDUE membutuhkan follow-up',
            'notifiable_type' => $invoice->getMorphClass(),
            'notifiable_id' => (string) $invoice->getKey(),
        ]);

        $this->artisan('central:notifications-backfill')
            ->expectsOutput('DONE: 0 notification(s) prepared, 3 skipped.')
            ->assertExitCode(0);

        $this->assertSame(3, CentralNotification::query()->count());
    }
}
