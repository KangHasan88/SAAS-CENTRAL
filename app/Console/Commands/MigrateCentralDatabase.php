<?php

namespace App\Console\Commands;

use App\Services\Central\CentralDatabaseMigrator;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Throwable;

class MigrateCentralDatabase extends Command
{
    protected $signature = 'saas:central-migrate
        {target : Configured target database connection}
        {--source=sqlite : Source database connection}
        {--execute : Copy Central data into the empty target}
        {--confirm= : Exact target database name required with --execute}';

    protected $description = 'Inspect or copy Central data into a dedicated empty production database';

    public function handle(CentralDatabaseMigrator $migrator): int
    {
        $source = (string) $this->option('source');
        $target = (string) $this->argument('target');

        try {
            $report = $migrator->inspect($source, $target);

            $this->table(
                ['Table', 'Source rows', 'Target rows'],
                collect($report['tables'])->map(fn (array $counts, string $table): array => [$table, $counts['source'], $counts['target']])->values()->all(),
            );
            $this->line("Target driver: {$report['target_driver']}");
            $this->line("Target database: {$report['target_database']}");

            if (! $this->option('execute')) {
                $this->info($report['target_empty']
                    ? 'Dry-run passed. Target is empty; no data was written.'
                    : 'Dry-run completed. Target is not empty; execution will be refused.');

                return $report['target_empty'] ? self::SUCCESS : self::FAILURE;
            }

            if (! $report['target_empty']) {
                $this->error('Target is not empty. No data was written.');

                return self::FAILURE;
            }

            if ((string) $this->option('confirm') !== $report['target_database']) {
                $this->error('Confirmation must exactly match the target database name. No data was written.');

                return self::FAILURE;
            }

            $migrator->migrate($source, $target);
            $this->info('Central data migration completed and row counts match.');

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->implode(' '));

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Central migration failed and the target transaction was rolled back.');

            return self::FAILURE;
        }
    }
}
