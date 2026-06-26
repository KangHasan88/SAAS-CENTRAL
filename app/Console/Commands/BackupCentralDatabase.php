<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use SQLite3;
use Throwable;

class BackupCentralDatabase extends Command
{
    protected $signature = 'saas:central-backup {--directory=backups/central : Relative directory below storage/app}';

    protected $description = 'Create and verify a consistent Central SQLite snapshot before database migration';

    public function handle(Filesystem $files): int
    {
        if (config('database.default') !== 'sqlite') {
            $this->error('Central backup command only supports the pre-migration SQLite database.');

            return self::FAILURE;
        }

        $sourcePath = (string) config('database.connections.sqlite.database');
        if ($sourcePath === '' || ! is_file($sourcePath)) {
            $this->error('Configured Central SQLite database file was not found.');

            return self::FAILURE;
        }

        $relativeDirectory = trim(str_replace('\\', '/', (string) $this->option('directory')), '/');
        if ($relativeDirectory === '' || Str::startsWith($relativeDirectory, '.') || str_contains($relativeDirectory, '..')) {
            $this->error('Backup directory must be a safe relative path below storage/app.');

            return self::FAILURE;
        }

        $directory = storage_path('app/'.$relativeDirectory);
        $files->ensureDirectoryExists($directory, 0700, true);
        @chmod($directory, 0700);

        $stamp = now()->format('Ymd-His');
        $suffix = Str::lower(Str::random(8));
        $backupPath = $directory."/central-{$stamp}-{$suffix}.sqlite";
        $manifestPath = $backupPath.'.json';

        try {
            $source = new SQLite3($sourcePath, SQLITE3_OPEN_READONLY);
            $destination = new SQLite3($backupPath, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);

            if (! $source->backup($destination)) {
                throw new \RuntimeException('SQLite online backup did not complete.');
            }

            $destination->close();
            $source->close();

            $snapshot = new SQLite3($backupPath, SQLITE3_OPEN_READONLY);
            $integrity = (string) $snapshot->querySingle('PRAGMA integrity_check');
            if ($integrity !== 'ok') {
                throw new \RuntimeException("Snapshot integrity check failed: {$integrity}");
            }

            $tables = $this->tableCounts($snapshot);
            $snapshot->close();

            @chmod($backupPath, 0600);
            $manifest = [
                'created_at' => now()->toIso8601String(),
                'source' => basename($sourcePath),
                'snapshot' => basename($backupPath),
                'size_bytes' => filesize($backupPath),
                'sha256' => hash_file('sha256', $backupPath),
                'integrity' => $integrity,
                'tables' => $tables,
            ];
            $files->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);
            @chmod($manifestPath, 0600);
        } catch (Throwable $exception) {
            $files->delete([$backupPath, $manifestPath]);
            report($exception);
            $this->error('Central snapshot failed validation; partial files were removed.');

            return self::FAILURE;
        }

        $this->info('Central SQLite snapshot created and verified.');
        $this->line("Snapshot: {$backupPath}");
        $this->line("Manifest: {$manifestPath}");
        $this->line('SHA-256: '.$manifest['sha256']);

        return self::SUCCESS;
    }

    private function tableCounts(SQLite3 $database): array
    {
        $tables = [];
        $result = $database->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $name = (string) $row['name'];
            $quotedName = '"'.str_replace('"', '""', $name).'"';
            $tables[$name] = (int) $database->querySingle("SELECT COUNT(*) FROM {$quotedName}");
        }

        return $tables;
    }
}
