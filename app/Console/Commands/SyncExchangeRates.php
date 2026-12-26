<?php

namespace App\Console\Commands;

use App\Services\ExchangeRateSyncService;
use Illuminate\Console\Command;

class SyncExchangeRates extends Command
{
    protected $signature = 'finance:sync-rates {--date= : Tanggal berlaku YYYY-MM-DD (default hari ini)}';

    protected $description = 'Sinkronkan kurs mata uang dari API JSON eksternal yang dikonfigurasi (SAAS_EXCHANGE_RATE_URL).';

    public function handle(ExchangeRateSyncService $service): int
    {
        try {
            $result = $service->sync($this->option('date') ?: null);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Kurs tersinkron '.$result['count'].' mata uang per '.$result['date']
            .' (basis '.$result['base'].', provider '.$result['provider'].'): '.implode(', ', array_keys($result['saved'])));

        return self::SUCCESS;
    }
}
