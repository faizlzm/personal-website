<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PortfolioDeploymentChecks;
use Illuminate\Console\Command;

final class PortfolioPreflightCommand extends Command
{
    protected $signature = 'portfolio:preflight {--production : Enforce production configuration} {--database : Run read-only checks against the configured database}';
    protected $description = 'Inspect deployment readiness without changing database records or printing credentials';

    public function handle(PortfolioDeploymentChecks $checks): int
    {
        $strict = $this->option('production') || app()->environment('production');
        $rows = $checks->run($strict, (bool) $this->option('database'));
        $this->info($strict ? 'Production preflight' : 'Local preflight (not a production approval)');
        $this->table(['Status','Check','Detail'], array_map('array_values', $rows));
        $failed = count(array_filter($rows, static fn ($row) => $row['status'] === 'FAIL'));
        if ($failed) {
            $this->error("Preflight failed: {$failed} blocking check(s).");
            return self::FAILURE;
        }
        $this->info('Automated preflight passed. Manual release gates still apply.');
        return self::SUCCESS;
    }
}
