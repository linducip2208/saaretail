<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Menjalankan satu artisan command dalam konteks tiap tenant aktif.
 * Dipakai scheduler/queue agar job terjadwal tetap memakai database
 * tenant yang benar (restorasi konteks per tenant, purge tiap iterasi).
 *
 * Contoh: php artisan saas:for-each-tenant pos:send-daily-report
 */
class ForEachTenant extends Command
{
    protected $signature = 'saas:for-each-tenant
        {target : Artisan command yang dijalankan per tenant}
        {--tenant= : Batasi ke ID/slug satu tenant}
        {--args=* : Argumen tambahan dalam bentuk --kunci=nilai}';

    protected $description = 'Jalankan command dalam konteks tiap tenant aktif (restorasi + purge per tenant).';

    public function handle(TenantDatabaseManager $db): int
    {
        $target = (string) $this->argument('target');

        // Perintah SaaS sadar-tenant (saas:*) menerima identitas tenant via
        // argumen/opsi {tenant}: panggil di central TANPA switch koneksi
        // (nested Artisan::call mewarisi default connection pemanggil).
        // Perintah aplikasi (pos:*) tidak sadar-tenant: switch per iterasi.
        $query = Tenant::where('status', 'active');
        if ($slug = $this->option('tenant')) {
            $query->where(fn ($q) => $q->where('id', $slug)->orWhere('slug', $slug));
        }
        $params = [];
        foreach ((array) $this->option('args') as $a) {
            if (str_contains($a, '=')) {
                [$k, $v] = explode('=', $a, 2);
                $params[$k] = $v;
            } else {
                $params[] = $a;
            }
        }
        $failed = 0;
        foreach ($query->get() as $tenant) {
            $this->line('→ '.$tenant->slug);
            try {
                if (str_starts_with($target, 'saas:')) {
                    $def = Artisan::all()[$target]->getDefinition();
                    $tenantParam = $def->hasArgument('tenant') ? ['tenant' => $tenant->slug]
                        : ($def->hasOption('tenant') ? ['--tenant' => $tenant->slug] : []);
                    $code = Artisan::call($target, $tenantParam + $params);
                } else {
                    $db->useTenant($tenant);
                    try {
                        $code = Artisan::call($target, $params);
                    } finally {
                        $db->restoreCentral();
                    }
                }
                if ($code !== 0) {
                    $failed++;
                    $this->error('  exit '.$code);
                }
            } catch (\Throwable $e) {
                $failed++;
                $db->restoreCentral();
                $this->error('  '.$e->getMessage());
            }
        }
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
