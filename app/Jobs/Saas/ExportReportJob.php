<?php

namespace App\Jobs\Saas;

use App\Services\Saas\ReportEngineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExportReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $exportId) {}

    public function handle(ReportEngineService $engine): void
    {
        $engine->processExport($this->exportId);
    }
}
