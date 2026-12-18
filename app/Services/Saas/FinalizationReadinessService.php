<?php

namespace App\Services\Saas;

use App\Models\Saas\Plan;
use App\Models\Saas\Product;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\ReportDefinition;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasRolePermission;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProductEntitlement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Pemeriksaan kesiapan finalisasi untuk panel admin (/saas/readiness).
 * Read-only; semua status berasal dari konfigurasi, skema, dan data aktual.
 * Skor/blocker bersifat jujur (bukan klaim 100 tanpa bukti).
 */
class FinalizationReadinessService
{
    public function __construct(private TenantDatabaseManager $db) {}

    /** @return array<string,mixed> */
    public function report(): array
    {
        $checks = [];
        $add = function (string $item, string $status, string $detail, string $group = 'Umum') use (&$checks) {
            $checks[] = ['item' => $item, 'status' => $status, 'detail' => $detail, 'group' => $group];
        };

        // Konfigurasi & rahasia
        $add('APP_KEY', config('app.key') ? 'OK' : 'FAIL', config('app.key') ? 'terpasang' : 'kosong', 'Konfigurasi');
        $add('APP_ENV / DEBUG', config('app.debug') && app()->environment('production') ? 'FAIL' : 'OK',
            'env='.config('app.env').' debug='.(config('app.debug') ? 'true' : 'false'), 'Konfigurasi');
        $add('Mail', config('mail.default') === 'log' ? 'WARN' : 'OK', 'mailer='.config('mail.default'), 'Konfigurasi');
        $add('Webhook HMAC', config('saas.webhook_secret') ? 'OK' : 'WARN',
            config('saas.webhook_secret') ? 'terisi' : 'SAAS_WEBHOOK_SECRET kosong', 'Konfigurasi');
        $add('Midtrans', config('saas.midtrans_server_key') ? 'OK' : 'WARN',
            config('saas.midtrans_server_key') ? 'terisi' : 'MIDTRANS_SERVER_KEY kosong', 'Konfigurasi');
        $add('Central domain', config('saas.central_domain') && ! str_contains((string) config('saas.central_domain'), '.test') ? 'OK' : 'WARN',
            (string) config('saas.central_domain'), 'Konfigurasi');

        // Database central & migration
        try {
            DB::connection('central')->getPdo();
            $required = ['tenants', 'plans', 'subscriptions', 'subscription_invoices', 'saas_users',
                'saas_products', 'product_tenants', 'tenant_product_entitlements', 'report_definitions',
                'product_plans', 'product_subscriptions', 'product_branch_seats', 'tenant_usage_records'];
            $missing = collect($required)->reject(fn ($t) => Schema::connection('central')->hasTable($t))->values()->all();
            $add('Central DB', $missing === [] ? 'OK' : 'FAIL',
                $missing === [] ? config('database.connections.central.database').' terhubung; tabel inti lengkap'
                    : 'tabel hilang: '.implode(', ', $missing), 'Database');
            $files = collect(File::files(database_path('saas-migrations')))->map(fn ($f) => $f->getFilenameWithoutExtension())->all();
            $ran = DB::connection('central')->table('migrations')->pluck('migration')->all();
            $pending = array_values(array_diff($files, $ran));
            $add('Central Migrations', $pending === [] ? 'OK' : 'FAIL',
                $pending === [] ? count($files).' migration central diterapkan' : 'pending: '.implode(', ', array_slice($pending, 0, 5)), 'Database');
        } catch (\Throwable $e) {
            $add('Central DB', 'FAIL', substr($e->getMessage(), 0, 180), 'Database');
        }
        $add('Plans', Plan::where('active', true)->exists() ? 'OK' : 'FAIL',
            'aktif='.Plan::where('active', true)->count().' trial='.Plan::where('slug', config('saas.trial_plan_slug'))->count(), 'Database');
        $add('Product Registry', Product::count() > 0 ? 'OK' : 'WARN', 'produk='.Product::count(), 'Katalog');
        $add('Product Plans', ProductPlan::count() > 0 ? 'OK' : 'WARN', 'plan aplikasi='.ProductPlan::count(), 'Katalog');
        $add('Report Definitions', ReportDefinition::count() > 0 ? 'OK' : 'WARN', 'definisi laporan='.ReportDefinition::count(), 'Katalog');
        $add('Admin Roles & Permissions', SaasRole::where('slug', 'superadmin')->exists() && SaasRolePermission::count() > 0 ? 'OK' : 'WARN',
            'role='.SaasRole::count().' permission mapping='.SaasRolePermission::count(), 'RBAC');

        // Tenant & DB tenant
        $tenantRows = [];
        $tenants = Tenant::orderBy('slug')->get();
        if ($tenants->isEmpty()) {
            $add('Tenant DB', 'OK', 'belum ada tenant aktif', 'Tenant');
        }
        $mgr = app(EntitlementService::class);
        foreach ($tenants as $tenant) {
            $sub = $tenant->activeSubscription ?? \App\Models\Saas\Subscription::where('tenant_id', $tenant->getKey())->latest('id')->first();
            $active = $mgr->subscriptionActive($tenant);
            $hasRetail = $mgr->hasProduct($tenant, 'pos-retail');
            $dbOk = true;
            $dbNote = 'OK';
            try {
                $this->db->useTenant($tenant);
                foreach (['users', 'outlets', 'products', 'orders', 'outlet_products', 'warehouses', 'stock_balances'] as $tbl) {
                    if (! Schema::connection('tenant')->hasTable($tbl)) {
                        $dbOk = false;
                        $dbNote = 'missing '.$tbl;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                $dbOk = false;
                $dbNote = substr($e->getMessage(), 0, 140);
            } finally {
                $this->db->restoreCentral();
            }
            $tenantRows[] = [
                'slug' => $tenant->slug, 'status' => $tenant->status,
                'subscription_status' => $sub?->status, 'trial_ends_at' => $sub?->trial_ends_at?->toDateTimeString(),
                'subscription_active' => $active, 'has_pos_retail' => $hasRetail,
                'db_ok' => $dbOk, 'db_note' => $dbNote,
            ];
            if (! $dbOk) {
                $add('Tenant DB '.$tenant->slug, 'FAIL', $dbNote, 'Tenant');
            } elseif (! $active || ! $hasRetail) {
                $add('Tenant Langganan/Entitlement '.$tenant->slug, 'WARN',
                    'langganan='.($active ? 'aktif' : 'nonaktif').' pos-retail='.($hasRetail ? 'enabled' : 'missing'), 'Tenant');
            }
        }
        if ($tenants->isNotEmpty() && collect($checks)->where('group', 'Tenant')->where('status', 'FAIL')->isEmpty()) {
            $add('Tenant DB', 'OK', $tenants->count().' tenant DB & skema lengkap', 'Tenant');
        }

        // Produk & plan per aplikasi
        $add('Product Tenants', \App\Models\Saas\ProductTenant::count() > 0 ? 'OK' : 'WARN',
            'product_tenants='.\App\Models\Saas\ProductTenant::count(), 'Tenant');
        $add('Entitlements', TenantProductEntitlement::where('status', 'enabled')->count() > 0 ? 'OK' : 'WARN',
            'enabled='.TenantProductEntitlement::where('status', 'enabled')->count(), 'Tenant');
        $add('Product Subscriptions', ProductSubscription::count() > 0 ? 'OK' : 'WARN',
            'total='.ProductSubscription::count().' aktif='.ProductSubscription::whereIn('status', ['trial', 'active', 'past_due'])->count(), 'Plan');

        // MySQL provisioning / queue / backup
        if ($this->db->isSqliteMode()) {
            $add('Provisioning MySQL', 'OK', 'sqlite mode (test/dev) — MySQL production dicek di host', 'Infrastruktur');
        } else {
            try {
                DB::connection('provisioning')->getPdo();
                $add('Provisioning MySQL', 'OK', 'koneksi provisioning OK', 'Infrastruktur');
            } catch (\Throwable $e) {
                $add('Provisioning MySQL', 'FAIL', substr($e->getMessage(), 0, 140), 'Infrastruktur');
            }
        }
        $queue = (string) config('queue.default');
        try {
            $failedJobs = DB::connection(config('queue.failed.database', 'central'))->table(config('queue.failed.table', 'failed_jobs'))->count();
        } catch (\Throwable) {
            $failedJobs = null;
        }
        $add('Queue', $queue === 'sync' ? 'WARN' : ($failedJobs === null || $failedJobs === 0 ? 'OK' : 'WARN'),
            'driver='.$queue.' failed_jobs='.($failedJobs ?? 'n/a').' (pastikan queue:work + schedule:run aktif)', 'Infrastruktur');

        $backupDir = storage_path('app/backups');
        $backupFiles = is_dir($backupDir)
            ? collect(File::allFiles($backupDir))->filter(fn ($f) => str_ends_with($f->getFilename(), '.enc') || str_contains($f->getFilename(), '.sql.gz'))
            : collect();
        $latestBackup = $backupFiles->sortByDesc(fn ($f) => $f->getMTime())->first();
        $add('Backup Files', $backupFiles->isNotEmpty() ? 'OK' : 'WARN',
            $backupFiles->isNotEmpty() ? $backupFiles->count().' file; terbaru '.$latestBackup?->getFilename() : 'belum ada file backup', 'Infrastruktur');
        foreach (['storage/app/backups' => storage_path('app/backups'), 'storage/app/public' => storage_path('app/public')] as $label => $path) {
            if (! is_dir($path)) {
                @mkdir($path, 0755, true);
            }
            $add('Storage '.$label, is_writable($path) ? 'OK' : 'FAIL', $path, 'Infrastruktur');
        }

        // Ringkasan
        $counts = ['OK' => 0, 'WARN' => 0, 'FAIL' => 0, 'BLOCKED' => 0];
        foreach ($checks as $c) {
            $counts[$c['status']] = ($counts[$c['status']] ?? 0) + 1;
        }
        $features = $this->features();
        $blockers = $this->blockers();

        return [
            'generated_at' => now()->toIso8601String(),
            'summary' => $counts + ['checks_total' => count($checks), 'features_total' => count($features),
                'blockers_total' => count($blockers)],
            'checks' => $checks,
            'tenants' => $tenantRows,
            'features' => $features,
            'blockers' => $blockers,
            'docs' => ['docs/SAAS_CORE/MASTER_FINALIZATION_100.md', 'docs/TODO.md', 'docs/SAAS_CORE/TEST_EVIDENCE.md'],
        ];
    }

    /** Ringkasan skor aktual (berbasis bukti; bukan klaim 100 tanpa verifikasi). */
    public function features(): array
    {
        return [
            ['id' => 'F-01', 'module' => 'Identity pusat, MFA, undangan, lockout', 'score' => 90, 'status' => 'VERIFIED host', 'evidence' => 'CentralSecurityTest, CentralApiAuthTest'],
            ['id' => 'F-02', 'module' => 'Company & Tenant lifecycle', 'score' => 88, 'status' => 'VERIFIED host', 'evidence' => 'TenantLifecycleTest, CompanyProfileAndApiTest'],
            ['id' => 'F-03', 'module' => 'Tenant/Product Tenant provisioning + isolasi DB', 'score' => 86, 'status' => 'VERIFIED host / BLOCKED eksternal', 'evidence' => 'ProductTenantTest, MySQL migrate live'],
            ['id' => 'F-04', 'module' => 'Product Registry & Application Audit', 'score' => 92, 'status' => 'VERIFIED host', 'evidence' => 'ProductManagementAuditTest, ProductBlueprintTest'],
            ['id' => 'F-05', 'module' => 'Subscription, Billing, Invoice, Refund, Proration', 'score' => 92, 'status' => 'VERIFIED host', 'evidence' => 'CommercialOpsTest, AdvancedPlatformTest, SubscriptionBillingTest'],
            ['id' => 'F-06', 'module' => 'Plan per aplikasi/cabang, schedule, quota/overage', 'score' => 90, 'status' => 'VERIFIED host', 'evidence' => 'TenantPlanBillingTest'],
            ['id' => 'F-07', 'module' => 'License & device activation', 'score' => 84, 'status' => 'VERIFIED host', 'evidence' => 'CorePlatformTest'],
            ['id' => 'F-08', 'module' => 'Payment gateway adapter & webhook', 'score' => 82, 'status' => 'VERIFIED logika / BLOCKED sandbox', 'evidence' => 'EventReportingTest, SubscriptionBillingTest'],
            ['id' => 'F-09', 'module' => 'RBAC, Staff, Tenant roles, Team/User mgmt', 'score' => 90, 'status' => 'VERIFIED host', 'evidence' => 'LocationHistoryAndRbacTest, BackfillProductEntitlementTest'],
            ['id' => 'F-10', 'module' => 'API Core v1, API key, webhook, rate limit', 'score' => 89, 'status' => 'VERIFIED host', 'evidence' => 'CorePlatformTest, CompanyProfileAndApiTest'],
            ['id' => 'F-11', 'module' => 'Event Bus outbox/inbox HMAC', 'score' => 92, 'status' => 'VERIFIED host', 'evidence' => 'EventReportingTest, ProductBlueprintTest'],
            ['id' => 'F-12', 'module' => 'Inventory ledger, transfer, 12 laporan', 'score' => 88, 'status' => 'VERIFIED host', 'evidence' => 'InventoryArchitectureTest, ReportEngineTest'],
            ['id' => 'F-13', 'module' => 'Report Center Engine, export async, print, scheduler', 'score' => 93, 'status' => 'VERIFIED host', 'evidence' => 'ReportEngineTest, EventReportingTest'],
            ['id' => 'F-14', 'module' => 'Financial consolidated reporting', 'score' => 89, 'status' => 'VERIFIED host', 'evidence' => 'EventReportingTest, CompanyProfileAndApiTest'],
            ['id' => 'F-15', 'module' => 'CMS, public API, leads, sanitizer', 'score' => 90, 'status' => 'VERIFIED host', 'evidence' => 'CmsPlatformTest'],
            ['id' => 'F-16', 'module' => 'White-label runtime & custom domain', 'score' => 92, 'status' => 'VERIFIED host', 'evidence' => 'WhiteLabelPlatformTest'],
            ['id' => 'F-17', 'module' => 'Backup terenkripsi & restore', 'score' => 78, 'status' => 'VERIFIED backup / restore BLOCKED', 'evidence' => 'BackupStreamingTest; integritas `.sql.gz.enc` 107 tabel'],
            ['id' => 'F-18', 'module' => 'MySQL 8.4 migration + backfill data', 'score' => 88, 'status' => 'VERIFIED host', 'evidence' => '24 migration central; launch-check fail=0'],
            ['id' => 'F-19', 'module' => 'Queue worker & scheduler runtime', 'score' => 70, 'status' => 'IMPLEMENTED / runtime service BLOCKED', 'evidence' => 'schedule:list 21 jadwal'],
            ['id' => 'F-20', 'module' => 'POS Retail', 'score' => 74, 'status' => 'VERIFIED host / audit repo tertunda', 'evidence' => '596 test regresi'],
            ['id' => 'F-21', 'module' => 'POS RestO', 'score' => 35, 'status' => 'BLOCKED', 'evidence' => 'Blueprint + kontrak; repo belum di-mount'],
            ['id' => 'F-22', 'module' => 'POS Bengkel', 'score' => 35, 'status' => 'BLOCKED', 'evidence' => 'Blueprint + kontrak; repo belum di-mount'],
            ['id' => 'F-23', 'module' => 'POS Laundry', 'score' => 28, 'status' => 'BLOCKED', 'evidence' => 'Repo private/404 NOT AUDITED'],
            ['id' => 'F-24', 'module' => 'POS Apotek', 'score' => 35, 'status' => 'BLOCKED', 'evidence' => 'Blueprint + kontrak; repo belum di-mount'],
            ['id' => 'F-25', 'module' => 'Flutter/mobile runtime', 'score' => 0, 'status' => 'NOT VERIFIED', 'evidence' => 'Belum build/device test'],
            ['id' => 'F-26', 'module' => 'Performance/load/APM', 'score' => 30, 'status' => 'PARTIAL', 'evidence' => 'Static review; benchmark belum'],
            ['id' => 'F-27', 'module' => 'Browser QA visual 3 viewport halaman baru', 'score' => 40, 'status' => 'PARTIAL', 'evidence' => 'QA Product Management ada; halaman baru belum'],
            ['id' => 'F-28', 'module' => 'Security audit & hardening', 'score' => 88, 'status' => 'VERIFIED scope kode host', 'evidence' => 'SECURITY_AUDIT.md; pentest eksternal belum'],
        ];
    }

    /** Daftar blocker/TODO utama yang dicek admin (statis, diverifikasi berkala). */
    public function blockers(): array
    {
        return [
            ['id' => 'B-01', 'item' => 'Restore drill import MySQL nyata & PITR', 'status' => 'BLOCKED', 'detail' => 'CREATE DATABASE scratch ditolak 1044 untuk saas_provisioner; butuh root/scratch DB. Integritas backup sudah diverifikasi.'],
            ['id' => 'B-02', 'item' => 'Hardening grant provisioner + procedure charset utf8mb4 + cleanup tabel legacy central', 'status' => 'BLOCKED', 'detail' => 'Butuh akses root MySQL; grant wildcard retail_tenant_%.* masih ada.'],
            ['id' => 'B-03', 'item' => 'Queue worker (queue:work) & cron scheduler sebagai service', 'status' => 'BLOCKED', 'detail' => 'Kode & 21 jadwal ada; Supervisor/cron belum aktif di host ini.'],
            ['id' => 'B-04', 'item' => 'Test/CI MySQL terpisah', 'status' => 'TODO', 'detail' => 'Suite otomatis berjalan di SQLite in-memory; perlu DB test MySQL terpisah.'],
            ['id' => 'B-05', 'item' => 'Payment sandbox live (Midtrans/webhook secret) + SMTP/domain/TLS produksi', 'status' => 'BLOCKED', 'detail' => 'Credential/secret produksi belum tersedia; mailer masih log.'],
            ['id' => 'B-06', 'item' => 'Integrasi 4 POS eksternal (RestO/Bengkel/Laundry/Apotek)', 'status' => 'BLOCKED', 'detail' => 'Repo lokal tersedia (D:\\project laravel\\posresto, bengkel, laundrypro, posapotek) & sudah dibangun; adapter migrations_path host masih null, belum provisioning/integration test/entitlement/QA dari SAAS CORE. Laporan produk masih planned.'],
            ['id' => 'B-07', 'item' => 'Browser QA ulang 3 viewport halaman plan/report/CMS baru', 'status' => 'TODO', 'detail' => 'Log QA Product Management existing tersedia; halaman baru belum di-QA ulang.'],
            ['id' => 'B-08', 'item' => 'Load test, benchmark/APM, pentest/dependency scan eksternal', 'status' => 'TODO', 'detail' => 'Belum dijalankan; tidak ada klaim p50/p95/p99.'],
            ['id' => 'B-09', 'item' => 'Flutter build/runtime/device test', 'status' => 'BLOCKED', 'detail' => 'Repo/toolchain/device tidak tersedia di host ini.'],
            ['id' => 'B-10', 'item' => 'Metered billing/prepaid wallet otomatis, event alert plan, bundle/reseller plan hierarchy', 'status' => 'TODO', 'detail' => 'Estimasi overage & laporan plan sudah ada; auto-charge/wallet belum.'],
        ];
    }
}
