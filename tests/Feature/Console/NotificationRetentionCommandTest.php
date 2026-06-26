<?php

namespace Tests\Feature\Console;

use App\Models\Central\CentralNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationRetentionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_retention_dry_run_does_not_delete_rows(): void
    {
        CentralNotification::query()->create([
            'category' => 'billing',
            'severity' => 'info',
            'status' => 'read',
            'title' => 'Old notification',
            'message' => 'Archived candidate.',
        ])->forceFill([
            'created_at' => now()->subDays(200),
            'updated_at' => now()->subDays(200),
            'read_at' => now()->subDays(199),
        ])->save();

        $this->artisan('saas:notification-retention --days=180')
            ->expectsOutput('Dry-run only. No rows were archived or deleted.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('central_notifications', [
            'title' => 'Old notification',
        ]);
    }

    public function test_notification_retention_archives_only_old_read_rows(): void
    {
        Storage::fake('local');

        CentralNotification::query()->create([
            'category' => 'billing',
            'severity' => 'info',
            'status' => 'read',
            'title' => 'Old read notification',
            'message' => 'Archive me.',
        ])->forceFill([
            'created_at' => now()->subDays(200),
            'updated_at' => now()->subDays(200),
            'read_at' => now()->subDays(199),
        ])->save();
        CentralNotification::query()->create([
            'category' => 'billing',
            'severity' => 'critical',
            'status' => 'unread',
            'title' => 'Old unread notification',
            'message' => 'Keep me.',
        ])->forceFill([
            'created_at' => now()->subDays(200),
            'updated_at' => now()->subDays(200),
        ])->save();

        $cutoff = now()->subDays(180)->startOfDay()->format('Y-m-d');

        $this->artisan("saas:notification-retention --days=180 --execute --confirm=PURGE-NOTIFICATIONS-BEFORE-{$cutoff}")
            ->assertExitCode(0);

        $this->assertDatabaseMissing('central_notifications', [
            'title' => 'Old read notification',
        ]);
        $this->assertDatabaseHas('central_notifications', [
            'title' => 'Old unread notification',
        ]);
    }
}
