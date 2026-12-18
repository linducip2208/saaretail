<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Plan;
use App\Models\Saas\SaasRole;
use App\Models\Saas\TenantDatabaseServer;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pre-flight check sebelum jualan Paket B.
 * Fail (exit 1): central tidak bisa diakses, tabel SaaS hilang,
 * tidak ada plan aktif / trial plan hilang, tidak ada server aktif
 * (mode mysql), tidak ada role saas. Selebihnya warning.
 */
class LaunchCheck extends Command
{
    protected $signature = 'saas:launch-check {--json : Keluarkan hasil sebagai JSON}';

    protected $description = 'Cek kesiapan jualan SaaS (central, plan, server, secrets, storage).';

    public function handle(TenantDatabaseManager $db): int
    {
        $checks = [];
        $fail = 0;
        $warn = 0;

        $add = function (string $item, string $status, string $detail = '') use (&$checks, &$fail, &$warn) {
            $checks[] = ['item' => $item, 'status' => $status, 'detail' => $detail];
            if ($status === 'FAIL') {
                $fail++;
            } elseif ($status === 'WARN') {
                $warn++;
            }
        };

        // 1. APP_KEY
        $key = (string) config('app.key', '');
        $add('APP_KEY', $key !== '' ? 'OK' : 'FAIL', $key !== '' ? 'terpasang (jangan diganti setelah tenant dibuat)' : 'kosong — kredensial tenant tidak bisa dienkripsi');

        // 2. Koneksi central + tabel inti.
        try {
            DB::connection('central')->getPdo();
            $missing = [];
            foreach ([
                'tenants', 'tenant_domains', 'plans', 'subscriptions', 'subscription_invoices', 'saas_users',
                'saas_products', 'product_tenants', 'report_definitions', 'product_plans',
                'product_subscriptions', 'product_branch_seats',
            ] as $t) {
                if (! Schema::connection('central')->hasTable($t)) {
                    $missing[] = $t;
                }
            }
            $add('Central DB', $missing === [] ? 'OK' : 'FAIL', $missing === [] ? config('database.connections.central.database').' terhubung' : 'tabel hilang: '.implode(',', $missing));
        } catch (\Throwable $e) {
            $add('Central DB', 'FAIL', substr($e->getMessage(), 0, 160));
        }

        // 2b. Semua migration central (database/saas-migrations) sudah diterapkan?
        try {
            $files = collect(\Illuminate\Support\Facades\File::files(database_path('saas-migrations')))
                ->map(fn ($f) => $f->getFilenameWithoutExtension())->all();
            $ran = Schema::connection('central')->hasTable('migrations')
                ? DB::connection('central')->table('migrations')->pluck('migration')->all()
                : [];
            $pending = array_values(array_diff($files, $ran));
            $add('Central Migrations', $pending === [] ? 'OK' : 'FAIL', $pending === []
                ? count($files).' migration central diterapkan'
                : 'pending '.count($pending).': '.implode(',', array_slice($pending, 0, 5)).(count($pending) > 5 ? ' ...' : ''));
        } catch (\Throwable $e) {
            $add('Central Migrations', 'FAIL', substr($e->getMessage(), 0, 160));
        }

        // 3. Plan + trial plan.
        try {
            $active = Plan::where('active', true)->count();
            $trialSlug = (string) config('saas.trial_plan_slug');
            $trial = Plan::where('slug', $trialSlug)->where('active', true)->exists();
            $add('Plans', $active >= 1 && $trial ? 'OK' : 'FAIL', "aktif: {$active}, trial '{$trialSlug}': ".($trial ? 'ada' : 'HILANG'));
        } catch (\Throwable $e) {
            $add('Plans', 'FAIL', substr($e->getMessage(), 0, 160));
        }

        // 4. Server DB (mode mysql wajib ada; sqlite cukup notice).
        try {
            if ($db->isSqliteMode()) {
                $add('DB Server', 'OK', 'sqlite mode (testing/dev) — produksi butuh server MySQL aktif');
            } else {
                $srv = TenantDatabaseServer::where('active', true)->count();
                $add('DB Server', $srv >= 1 ? 'OK' : 'FAIL', "server aktif: {$srv}");
            }
        } catch (\Throwable $e) {
            $add('DB Server', 'FAIL', substr($e->getMessage(), 0, 160));
        }

        // 4b. Kesehatan DB tenant aktif + skema baru (outlet_products/warehouses/stock_balances).
        try {
            $tenants = \App\Models\Saas\Tenant::where('status', 'active')->orderBy('slug')->limit(50)->get();
            if ($tenants->isEmpty()) {
                $add('Tenant DB', 'OK', 'belum ada tenant aktif (n/a)');
            } else {
                $bad = [];
                foreach ($tenants as $tenant) {
                    try {
                        $db->useTenant($tenant);
                        foreach (['users', 'outlets', 'products', 'orders', 'outlet_products', 'warehouses', 'stock_balances'] as $tbl) {
                            if (! Schema::connection('tenant')->hasTable($tbl)) {
                                $bad[] = $tenant->slug.':missing '.$tbl;
                            }
                        }
                    } catch (\Throwable $e) {
                        $bad[] = $tenant->slug.':'.substr($e->getMessage(), 0, 80);
                    } finally {
                        $db->restoreCentral();
                    }
                }
                $add('Tenant DB', $bad === [] ? 'OK' : 'FAIL', $bad === []
                    ? $tenants->count().' tenant DB terhubung & skema baru lengkap'
                    : implode('; ', array_slice($bad, 0, 3)));
            }
        } catch (\Throwable $e) {
            $add('Tenant DB', 'FAIL', substr($e->getMessage(), 0, 160));
        }

        // 5. Roles SaaS.
        try {
            $roles = SaasRole::whereIn('slug', ['superadmin', 'customer'])->pluck('slug')->all();
            $miss = array_diff(['superadmin', 'customer'], $roles);
            $add('SaaS Roles', $miss === [] ? 'OK' : 'FAIL', $miss === [] ? 'superadmin+customer ada' : 'hilang: '.implode(',', $miss));
        } catch (\Throwable $e) {
            $add('SaaS Roles', 'FAIL', substr($e->getMessage(), 0, 160));
        }

        // 6. Queue (provisioning & job tenant butuh worker).
        $queue = (string) config('queue.default', '');
        $add('Queue', in_array($queue, ['database', 'redis'], true) ? 'OK' : 'WARN', "driver: {$queue} — pastikan worker queue:work jalan");

        // 7. Mail (password owner + verifikasi dikirim via Mail).
        $mailer = (string) config('mail.default', '');
        $add('Mail', 'WARN', "mailer: {$mailer} — verifikasi/password owner dikirim email; log driver hanya untuk dev");

        // 8. Secrets billing.
        $add('Webhook HMAC', (string) config('saas.webhook_secret') !== '' ? 'OK' : 'WARN', config('saas.webhook_secret') !== '' ? 'SAAS_WEBHOOK_SECRET terisi' : 'kosong — hanya invoice manual yang bisa dipakai');
        $add('Midtrans', (string) config('saas.midtrans_server_key') !== '' ? 'OK' : 'WARN', config('saas.midtrans_server_key') !== '' ? 'MIDTRANS_SERVER_KEY terisi' : 'kosong — provider midtrans nonaktif');

        // 9. Domain + storage.
        $central = (string) config('saas.central_domain');
        $add('Central domain', $central !== '' && $central !== 'pos-retail.test' || app()->environment('local', 'testing') ? 'OK' : 'WARN', $central.' — wildcard *.'.$central.' + TLS wajib di prod');
        foreach (['backups' => storage_path('app/backups'), 'tenants-sqlite' => \App\Support\Saas\TenantPaths::dir()] as $label => $path) {
            if (! is_dir($path)) {
                @mkdir($path, 0755, true);
            }
            $add('Storage '.$label, is_writable($path) ? 'OK' : 'FAIL', $path);
        }

        // 10. Provisioning credentials (mysql).
        if (! $db->isSqliteMode()) {
            $pu = (string) config('saas.provisioning.username');
            $add('Provisioner', $pu !== '' ? 'OK' : 'FAIL', $pu !== '' ? "user {$pu} terkonfigurasi" : 'PROVISION_DB_USERNAME kosong');
        }

        if ($this->option('json')) {
            $this->line(json_encode(['fail' => $fail, 'warn' => $warn, 'checks' => $checks], JSON_PRETTY_PRINT));

            return $fail > 0 ? self::FAILURE : self::SUCCESS;
        }

        $this->table(['Item', 'Status', 'Detail'], array_map(fn ($c) => [$c['item'], $c['status'], $c['detail']], $checks));
        $this->info("Hasil: FAIL={$fail} WARN={$warn}");
        if ($fail > 0) {
            $this->error('Belum siap jualan — perbaiki item FAIL.');
            return self::FAILURE;
        }
        if ($warn > 0) {
            $this->warn('Siap soft-launch (invoice manual). Lengkapi WARN untuk auto-billing penuh.');
        } else {
            $this->info('Siap jualan Paket B penuh.');
        }

        return self::SUCCESS;
    }
}
