<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMigrationStatus;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class TenantMigrate extends Command
{
    protected $signature = 'saas:tenant-migrate
        {--tenant= : ID/slug satu tenant (default: semua tenant active)}
        {--retry-failed : Hanya tenant yang punya status migrasi failed}
        {--no-backup : Lewati backup terenkripsi sebelum migrasi}';

    protected $description = 'Menjalankan migrasi tenant dengan pelacakan per-tenant (tidak buta).';

    public function handle(TenantDatabaseManager $db): int
    {
        $query = Tenant::where('status', 'active');
        if ($slug = $this->option('tenant')) {
            $query->where(fn ($q) => $q->where('id', $slug)->orWhere('slug', $slug));
        }
        if ($this->option('retry-failed')) {
            $failedIds = TenantMigrationStatus::where('status', 'failed')->distinct()->pluck('tenant_id');
            $query->whereIn('id', $failedIds);
        }
        $tenants = $query->get();
        if ($tenants->isEmpty()) {
            $this->warn('Tidak ada tenant yang cocok.');
            return self::SUCCESS;
        }

        $failed = 0;
        foreach ($tenants as $tenant) {
            $this->line('→ '.$tenant->slug.' ('.$tenant->database_name.')');
            if (! $this->option('no-backup')) {
                try {
                    $code = Artisan::call('saas:backup-tenant', ['tenant' => $tenant->slug, '--encrypt' => true]);
                    if ($code !== 0) {
                        throw new \RuntimeException(trim(Artisan::output()) ?: 'backup gagal');
                    }
                    $this->line('  pre-backup OK');
                } catch (\Throwable $e) {
                    $failed++;
                    TenantMigrationStatus::create([
                        'tenant_id' => $tenant->getKey(), 'migration' => 'pre-backup-'.now()->format('YmdHis'),
                        'status' => 'failed', 'last_error' => 'Pre-backup gagal: '.substr($e->getMessage(), 0, 1800),
                    ]);
                    $this->error('  GAGAL pre-backup: '.$e->getMessage());
                    continue;
                }
            }
            try {
                $db->useTenant($tenant);
                Artisan::call('migrate', ['--database' => 'tenant', '--path' => 'database/migrations', '--force' => true]);
                $this->line(trim(Artisan::output()));
                $ran = DB::connection('tenant')->table('migrations')->pluck('migration')->all();
            } catch (\Throwable $e) {
                $failed++;
                $db->restoreCentral();
                TenantMigrationStatus::create([
                    'tenant_id' => $tenant->getKey(), 'migration' => 'batch-'.now()->format('YmdHis'),
                    'status' => 'failed', 'last_error' => substr($e->getMessage(), 0, 2000),
                ]);
                $this->error('  GAGAL: '.$e->getMessage());
                continue;
            }
            $db->restoreCentral();
            foreach ($ran as $m) {
                TenantMigrationStatus::updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'migration' => $m],
                    ['status' => 'migrated', 'ran_at' => now(), 'last_error' => null]
                );
            }
            $this->info('  OK ('.count($ran).' migrasi tercatat)');
        }
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
