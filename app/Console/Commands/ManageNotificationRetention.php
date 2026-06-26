<?php

namespace App\Console\Commands;

use App\Models\Central\CentralNotification;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

class ManageNotificationRetention extends Command
{
    protected $signature = 'saas:notification-retention
        {--days=180 : Keep notifications for this many days}
        {--execute : Archive and purge eligible rows}
        {--confirm= : Exact confirmation token printed by dry-run}';

    protected $description = 'Archive and purge old Central notifications using a guarded retention policy';

    public function handle(Filesystem $files): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);

        if ($days === false || $days < 30) {
            $this->error('Notification retention must be an integer of at least 30 days.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days)->startOfDay();
        $query = CentralNotification::query()
            ->where('created_at', '<', $cutoff)
            ->where('status', 'read');
        $count = (clone $query)->count();
        $token = 'PURGE-NOTIFICATIONS-BEFORE-'.$cutoff->format('Y-m-d');

        $this->table(['Retention', 'Cutoff', 'Eligible'], [[$days.' days', $cutoff->toDateTimeString(), $count]]);

        if (! $this->option('execute')) {
            $this->warn('Dry-run only. No rows were archived or deleted.');
            $this->line("Execute with --execute --confirm={$token}");

            return self::SUCCESS;
        }

        if (! hash_equals($token, (string) $this->option('confirm'))) {
            $this->error('Confirmation token does not match the current cutoff.');

            return self::FAILURE;
        }

        if ($count === 0) {
            $this->info('No notifications are eligible for retention purge.');

            return self::SUCCESS;
        }

        $directory = storage_path('app/private/notification-archives');
        $files->ensureDirectoryExists($directory, 0700, true);
        $base = 'notifications-before-'.$cutoff->format('Ymd').'-'.now()->format('YmdHis');
        $archivePath = $directory.'/'.$base.'.jsonl';
        $manifestPath = $archivePath.'.manifest.json';
        $handle = fopen($archivePath, 'wb');

        if ($handle === false) {
            $this->error('Unable to create notification archive.');

            return self::FAILURE;
        }

        try {
            $query->oldest('created_at')->chunkById(500, function ($notifications) use ($handle): void {
                foreach ($notifications as $notification) {
                    fwrite($handle, json_encode($notification->getAttributes(), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);
                }
            });
        } finally {
            fclose($handle);
        }

        @chmod($archivePath, 0600);
        $manifest = [
            'cutoff' => $cutoff->toISOString(),
            'row_count' => $count,
            'sha256' => hash_file('sha256', $archivePath),
            'created_at' => now()->toISOString(),
        ];
        $files->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);
        @chmod($manifestPath, 0600);

        $archivedRows = $this->countLines($archivePath);

        if ($archivedRows !== $count) {
            $files->delete([$archivePath, $manifestPath]);
            $this->error('Archive row count mismatch. No notification rows were deleted.');

            return self::FAILURE;
        }

        $deleted = DB::table('central_notifications')
            ->where('created_at', '<', $cutoff)
            ->where('status', 'read')
            ->delete();

        if ($deleted !== $count) {
            $this->error("Archive created, but deleted row count mismatch ({$deleted}/{$count}). Investigate before retrying.");

            return self::FAILURE;
        }

        $this->info("Archived and purged {$deleted} notification(s).");
        $this->line("Archive: {$archivePath}");
        $this->line("SHA-256: {$manifest['sha256']}");

        return self::SUCCESS;
    }

    private function countLines(string $path): int
    {
        $count = 0;
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return 0;
        }

        while (fgets($handle) !== false) {
            $count++;
        }

        fclose($handle);

        return $count;
    }
}
