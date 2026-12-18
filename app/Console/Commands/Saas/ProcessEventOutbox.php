<?php

namespace App\Console\Commands\Saas;

use App\Services\Saas\EventBusService;
use Illuminate\Console\Command;

class ProcessEventOutbox extends Command
{
    protected $signature = 'saas:events:process {--event= : Event ID tertentu} {--limit=50}';

    protected $description = 'Proses event outbox: kirim ke webhook company dengan signature, retry, dead-letter.';

    public function handle(EventBusService $events): int
    {
        $stats = $events->processOutbox($this->option('event'), (int) $this->option('limit'));
        $this->info(json_encode($stats));

        return self::SUCCESS;
    }
}
