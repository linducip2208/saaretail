<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\UsageMetric;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Snapshot pemakaian per tenant ke usage_metrics (periode = bulan berjalan).
 * Dijalankan harian 01:15 agar angka panel + enforcement kuota selalu segar.
 * Idempoten (updateOrCreate per tenant/metric/periode).
 */
class CollectUsage extends Command
{
    protected $signature = 'saas:collect-usage {--tenant= : ID/slug satu tenant (default: semua aktif)}';

    protected $description = 'Kumpulkan metrik pemakaian tenant (user, outlet, transaksi, storage).';

    public function handle(TenantDatabaseManager $db, EntitlementService $ent): int
    {
        $query = Tenant::where('status', 'active');
        if ($slug = $this->option('tenant')) {
            $query->where(fn ($q) => $q->where('id', $slug)->orWhere('slug', $slug));
        }
        $period = now()->startOfMonth();
        $count = 0;
        foreach ($query->get() as $tenant) {
            try {
                $db->useTenant($tenant);
                $users = (int) DB::connection('tenant')->table('users')->count();
                $outlets = (int) DB::connection('tenant')->table('outlets')->count();
                $tx = (int) DB::connection('tenant')->table('orders')
                    ->whereYear('created_at', now()->year)
                    ->whereMonth('created_at', now()->month)
                    ->count();
            } catch (\Throwable $e) {
                $db->restoreCentral();
                $this->error($tenant->slug.': '.$e->getMessage());
                continue;
            } finally {
                $db->restoreCentral();
            }
            // Storage dihitung dari central (akses file, tanpa switch DB).
            $storageMb = (int) floor($ent->storageUsageBytes($tenant) / 1048576);
            foreach (['users' => $users, 'outlets' => $outlets, 'transactions_monthly' => $tx, 'storage_mb' => $storageMb] as $key => $value) {
                UsageMetric::updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'metric_key' => $key, 'period' => $period],
                    ['value' => $value]
                );
            }
            $count++;
        }
        SaasAuditLog::create(['action' => 'usage.collected', 'detail' => "Snapshot usage {$count} tenant periode {$period}."]);
        $this->info("Usage terkumpul: {$count} tenant.");
        return self::SUCCESS;
    }
}
