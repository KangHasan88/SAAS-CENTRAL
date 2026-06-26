<?php

namespace App\Console\Commands;

use App\Services\Central\ProductionReadinessChecklist;
use Illuminate\Console\Command;

class CheckProductionReadiness extends Command
{
    protected $signature = 'saas:production-readiness';

    protected $description = 'Check security and infrastructure settings required before exposing the SaaS domain';

    public function handle(ProductionReadinessChecklist $readiness): int
    {
        $checks = $readiness->checks();
        $rows = $checks->map(fn (array $check): array => [
            $check['label'],
            $check['ready'] ? 'READY' : 'BLOCKED',
            $check['ready'] ? '-' : $check['action'],
        ])->all();

        $this->table(['Check', 'Status', 'Required action'], $rows);
        $failed = $checks->where('ready', false)->count();

        if ($failed > 0) {
            $this->error("Production preflight blocked by {$failed} check(s).");

            return self::FAILURE;
        }

        $this->info('Production preflight passed. DNS and TLS activation may proceed.');

        return self::SUCCESS;
    }
}
