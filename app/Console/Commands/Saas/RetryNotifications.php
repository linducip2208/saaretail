<?php

namespace App\Console\Commands\Saas;

use App\Services\Saas\NotificationService;
use Illuminate\Console\Command;

class RetryNotifications extends Command
{
    protected $signature = 'saas:notifications:retry {--limit=50}';

    protected $description = 'Coba ulang notifikasi SaaS berstatus failed (maks 3 percobaan).';

    public function handle(NotificationService $notifications): int
    {
        $stats = $notifications->retryFailed((int) $this->option('limit'));
        $this->info("Retry: {$stats['retried']}, sent: {$stats['sent']}, failed: {$stats['failed']}");

        return self::SUCCESS;
    }
}
