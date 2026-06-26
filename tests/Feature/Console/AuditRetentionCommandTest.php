<?php

namespace Tests\Feature\Console;

use App\Models\Central\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AuditRetentionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_retention_dry_run_does_not_delete_and_execute_archives_before_purge(): void
    {
        $directory = storage_path('app/private/audit-archives');
        File::deleteDirectory($directory);
        $this->travelTo(now()->startOfDay());

        AuditLog::query()->create([
            'event' => 'central.old',
            'auditable_type' => 'test',
            'auditable_id' => 1,
            'created_at' => now()->subDays(400),
        ]);
        AuditLog::query()->create([
            'event' => 'central.current',
            'auditable_type' => 'test',
            'auditable_id' => 2,
            'created_at' => now()->subDays(10),
        ]);

        $cutoff = now()->subDays(365)->startOfDay();
        $token = 'PURGE-AUDIT-BEFORE-'.$cutoff->format('Y-m-d');

        $this->artisan('saas:audit-retention', ['--days' => 365])
            ->expectsOutputToContain('Dry-run only')
            ->assertSuccessful();
        $this->assertDatabaseHas('audit_logs', ['event' => 'central.old']);

        $this->artisan('saas:audit-retention', [
            '--days' => 365,
            '--execute' => true,
            '--confirm' => $token,
        ])->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['event' => 'central.old']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'central.current']);

        $archives = File::glob($directory.'/audit-before-*.jsonl');
        $this->assertCount(1, $archives);
        $manifest = json_decode(File::get($archives[0].'.manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(1, $manifest['row_count']);
        $this->assertSame(hash_file('sha256', $archives[0]), $manifest['sha256']);

        File::deleteDirectory($directory);
    }

    public function test_retention_refuses_unsafe_window_and_wrong_confirmation(): void
    {
        $this->artisan('saas:audit-retention', ['--days' => 30])->assertFailed();
        $this->artisan('saas:audit-retention', [
            '--days' => 365,
            '--execute' => true,
            '--confirm' => 'wrong',
        ])->assertFailed();
    }
}
