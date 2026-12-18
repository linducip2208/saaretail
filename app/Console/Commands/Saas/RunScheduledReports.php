<?php

namespace App\Console\Commands\Saas;

use App\Services\Saas\ReportEngineService;
use Illuminate\Console\Command;

class RunScheduledReports extends Command
{
    protected $signature = 'saas:reports:run-scheduled {--limit=20}';

    protected $description = 'Jalankan laporan terjadwal yang jatuh tempo (membuat export async).';

    public function handle(ReportEngineService $engine): int
    {
        $count = $engine->runDueSchedules((int) $this->option('limit'));
        $this->info("Scheduled report dijalankan: {$count}");

        return self::SUCCESS;
    }
}
