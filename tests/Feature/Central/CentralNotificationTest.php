<?php

namespace Tests\Feature\Central;

use App\Models\Central\CentralNotification;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_and_mark_notification_as_read(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Notify', 'slug' => 'pt-notify', 'status' => 'active']);
        $notification = CentralNotification::query()->create([
            'tenant_id' => $tenant->getKey(),
            'category' => 'billing',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => 'Invoice overdue',
            'message' => 'Invoice tenant melewati jatuh tempo.',
            'action_label' => 'Buka billing',
            'action_url' => '/central/billing',
        ]);
        CentralNotification::query()->create([
            'category' => 'remote_health',
            'severity' => 'warning',
            'status' => 'unread',
            'title' => 'Remote module degraded',
            'message' => 'CRM response lambat.',
        ])->forceFill([
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(5),
        ])->save();

        $this->actingAs($this->centralAdmin())
            ->get(route('central.notifications.index', [
                'q' => 'notify',
                'status' => 'unread',
                'severity' => 'critical',
                'category' => 'billing',
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Notification Center')
            ->assertSee('Invoice overdue')
            ->assertSee('PT Notify')
            ->assertSee('Buka billing')
            ->assertSee('Tanggal mulai')
            ->assertSee('Umur unread tertua')
            ->assertSee('1 warning perlu dipantau')
            ->assertDontSee('Remote module degraded');

        $this->actingAs($this->centralAdmin())
            ->put(route('central.notifications.read', $notification))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('central_notifications', [
            'id' => $notification->getKey(),
            'status' => 'read',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.notification.read',
            'tenant_id' => $tenant->getKey(),
        ]);
    }

    public function test_limited_admin_needs_notification_permission(): void
    {
        $operator = User::factory()->create();
        $operator->forceFill([
            'is_central_admin' => true,
            'central_role' => 'operator',
            'central_permissions' => ['central.audit.view'],
            'status' => 'active',
        ])->save();

        $this->actingAs($operator)
            ->get(route('central.notifications.index'))
            ->assertForbidden();

        $operator->forceFill(['central_permissions' => ['central.notifications.view']])->save();

        $this->actingAs($operator)
            ->get(route('central.notifications.index'))
            ->assertOk();
    }

    public function test_notification_per_page_filter_is_guarded(): void
    {
        CentralNotification::query()->create([
            'category' => 'billing',
            'severity' => 'info',
            'status' => 'unread',
            'title' => 'Invoice ready',
            'message' => 'Invoice siap dicek.',
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.notifications.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->perPage() === 50)
            ->assertSee('50 notification');

        $this->actingAs($this->centralAdmin())
            ->get(route('central.notifications.index', ['per_page' => 500]))
            ->assertSessionHasErrors('per_page');
    }

    public function test_dashboard_surfaces_unread_notifications(): void
    {
        $tenant = Tenant::query()->create(['name' => 'PT Notify', 'slug' => 'pt-notify', 'status' => 'active']);
        CentralNotification::query()->create([
            'tenant_id' => $tenant->getKey(),
            'category' => 'provisioning',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => 'Provisioning DMS failed',
            'message' => 'Remote service menolak callback provisioning.',
            'action_label' => 'Buka tenant',
            'action_url' => '/central/tenants/'.$tenant->getKey(),
        ]);

        $this->actingAs($this->centralAdmin())
            ->get(route('central.dashboard'))
            ->assertOk()
            ->assertSee('Notification Center')
            ->assertSee('Provisioning DMS failed')
            ->assertSee('PT Notify')
            ->assertSee('1 critical belum dibaca')
            ->assertSee('nav-count', false);
    }

    public function test_admin_can_preview_and_apply_notification_backfill_from_ui(): void
    {
        Module::query()->create([
            'key' => 'crm',
            'name' => 'Customer Relationship',
            'deployment_mode' => 'remote',
            'remote_health_status' => 'down',
            'is_available' => true,
        ]);

        $admin = $this->centralAdmin();

        $this->actingAs($admin)
            ->post(route('central.notifications.backfill'), ['mode' => 'preview'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('central_notifications', 0);

        $this->actingAs($admin)
            ->post(route('central.notifications.backfill'), ['mode' => 'apply'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('central_notifications', [
            'category' => 'remote_health',
            'severity' => 'critical',
            'title' => 'Remote module Customer Relationship down',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.notification.backfill.apply',
        ]);
    }

    public function test_admin_can_mark_filtered_notifications_as_read(): void
    {
        CentralNotification::query()->create([
            'category' => 'billing',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => 'Invoice overdue',
            'message' => 'Invoice tenant melewati jatuh tempo.',
        ]);
        CentralNotification::query()->create([
            'category' => 'remote_health',
            'severity' => 'warning',
            'status' => 'unread',
            'title' => 'Remote module degraded',
            'message' => 'CRM response lambat.',
        ]);
        CentralNotification::query()->create([
            'category' => 'billing',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => 'Old invoice overdue',
            'message' => 'Invoice lama.',
        ])->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->save();

        $this->actingAs($this->centralAdmin())
            ->put(route('central.notifications.read-filtered'), [
                'severity' => 'critical',
                'category' => 'billing',
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('central_notifications', [
            'title' => 'Invoice overdue',
            'status' => 'read',
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'title' => 'Remote module degraded',
            'status' => 'unread',
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'title' => 'Old invoice overdue',
            'status' => 'unread',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'central.notification.bulk_read',
        ]);
    }

    public function test_admin_can_export_filtered_notifications(): void
    {
        $tenant = Tenant::query()->create(['name' => '=Formula Tenant', 'slug' => 'formula-tenant', 'status' => 'active']);
        CentralNotification::query()->create([
            'tenant_id' => $tenant->getKey(),
            'category' => 'billing',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => '=Invoice overdue',
            'message' => 'Invoice tenant melewati jatuh tempo.',
        ]);
        CentralNotification::query()->create([
            'category' => 'remote_health',
            'severity' => 'warning',
            'status' => 'unread',
            'title' => 'Remote module degraded',
            'message' => 'CRM response lambat.',
        ]);

        $response = $this->actingAs($this->centralAdmin())
            ->get(route('central.notifications.export', [
                'severity' => 'critical',
                'category' => 'billing',
            ]));

        $response->assertOk()->assertDownload();
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=Formula Tenant", $content);
        $this->assertStringContainsString("'=Invoice overdue", $content);
        $this->assertStringNotContainsString('Remote module degraded', $content);
    }

    private function centralAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_central_admin' => true, 'status' => 'active'])->save();

        return $admin;
    }
}
