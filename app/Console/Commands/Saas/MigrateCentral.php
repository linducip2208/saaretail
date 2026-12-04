<?php

namespace App\Console\Commands\Saas;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateCentral extends Command
{
    protected $signature = 'saas:migrate-central {--fresh : Drop semua tabel central lalu migrasi ulang (BERBAHAYA)}';

    protected $description = 'Menjalankan migrasi database central SaaS (database/saas-migrations).';

    public function handle(): int
    {
        $database = (config('database.connections.central.database') === ':memory:' || app()->runningUnitTests())
            ? config('database.default')
            : 'central';

        if ($this->option('fresh')) {
            if (! $this->confirm('Hapus SEMUA tabel central dan migrasi ulang? Data SaaS hilang.')) {
                return self::FAILURE;
            }
            Artisan::call('migrate:fresh', ['--database' => $database, '--path' => 'database/saas-migrations', '--force' => true]);
        } else {
            Artisan::call('migrate', ['--database' => $database, '--path' => 'database/saas-migrations', '--force' => true]);
        }
        $this->line(trim(Artisan::output()));
        $this->info('Migrasi central selesai pada koneksi ['.$database.'].');
        return self::SUCCESS;
    }
}
