<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantUserIndex;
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
            $this->syncUserDirectory($tenant);
            try {
                $slugs = \App\Models\Saas\ProductSubscription::where('tenant_id', $tenant->getKey())
                    ->whereIn('status', ['trial', 'active', 'past_due'])->distinct()->pluck('product_slug');
                foreach ($slugs as $slug) {
                    app(\App\Services\Saas\PlanAlertService::class)->checkProductQuota($tenant, (string) $slug);
                }
            } catch (\Throwable) {
            }
            $count++;
        }
        SaasAuditLog::create(['action' => 'usage.collected', 'detail' => "Snapshot usage {$count} tenant periode {$period}."]);
        $this->info("Usage terkumpul: {$count} tenant.");
        return self::SUCCESS;
    }

    /**
     * Sinkron direktori email → tenant (dipakai login satu domain).
     * Hanya dipanggil setelah koleksi metrik sukses agar entri basi
     * tidak terhapus saat tenant bermasalah.
     */
    private function syncUserDirectory(Tenant $tenant): void
    {
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant);
        try {
            $rows = DB::connection('tenant')->table('users')->select('email', 'name', 'role', 'active')->get();
        } finally {
            $db->restoreCentral();
        }
        $emails = [];
        foreach ($rows as $row) {
            $emails[] = strtolower($row->email);
            TenantUserIndex::updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'email' => strtolower($row->email)],
                ['name' => $row->name, 'role' => $row->role, 'active' => (bool) $row->active, 'last_seen_at' => now()]
            );
        }
        TenantUserIndex::where('tenant_id', $tenant->getKey())
            ->when(! empty($emails), fn ($q) => $q->whereNotIn('email', $emails), fn ($q) => $q->whereRaw('1 = 0'))
            ->delete();
    }
}
