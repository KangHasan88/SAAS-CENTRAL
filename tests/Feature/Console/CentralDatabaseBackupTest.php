<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use SQLite3;
use Tests\TestCase;

class CentralDatabaseBackupTest extends TestCase
{
    public function test_it_creates_verified_snapshot_and_manifest(): void
    {
        $sourceDirectory = database_path('testing-central-backup');
        $sourcePath = $sourceDirectory.'/central.sqlite';
        $backupRelativeDirectory = 'framework/testing/central-backup-output';
        $backupDirectory = storage_path('app/'.$backupRelativeDirectory);
        File::deleteDirectory($sourceDirectory);
        File::deleteDirectory($backupDirectory);
        File::ensureDirectoryExists($sourceDirectory);

        $database = new SQLite3($sourcePath);
        $database->exec('CREATE TABLE tenants (id TEXT PRIMARY KEY, name TEXT NOT NULL)');
        $database->exec("INSERT INTO tenants (id, name) VALUES ('tenant-1', 'Tenant One')");
        $database->close();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $sourcePath,
        ]);

        try {
            $this->artisan('saas:central-backup', ['--directory' => $backupRelativeDirectory])
                ->expectsOutputToContain('Central SQLite snapshot created and verified.')
                ->assertSuccessful();

            $snapshots = File::glob($backupDirectory.'/*.sqlite');
            $this->assertCount(1, $snapshots);
            $manifest = json_decode(File::get($snapshots[0].'.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('ok', $manifest['integrity']);
            $this->assertSame(1, $manifest['tables']['tenants']);
            $this->assertSame(hash_file('sha256', $snapshots[0]), $manifest['sha256']);

            $snapshot = new SQLite3($snapshots[0], SQLITE3_OPEN_READONLY);
            $this->assertSame('Tenant One', $snapshot->querySingle('SELECT name FROM tenants WHERE id = "tenant-1"'));
            $snapshot->close();
        } finally {
            File::deleteDirectory($sourceDirectory);
            File::deleteDirectory($backupDirectory);
        }
    }

    public function test_it_refuses_non_sqlite_central_database(): void
    {
        config(['database.default' => 'mysql']);

        $this->artisan('saas:central-backup')
            ->expectsOutputToContain('only supports the pre-migration SQLite database')
            ->assertFailed();
    }
}
