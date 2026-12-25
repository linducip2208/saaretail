<?php

namespace App\Services\Saas;

use App\Jobs\Saas\ProvisionProductTenantJob;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\ProductTenantMigrationStatus;
use App\Models\Saas\ProductTenantProvisioningJob;
use App\Models\Saas\ProductTenantProvisioningLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantDatabaseServer;
use App\Support\Saas\TenantPaths;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Provisioning Product Tenant (Company + Product) dengan database terisolasi.
 * Idempotent, lock, retry, log per langkah, cleanup saat gagal; tenant baru
 * ACTIVE hanya setelah create DB + migrasi produk + bootstrap + health check sukses.
 */
class ProductTenantProvisioner
{
    public function __construct(
        private ProductTenantDatabaseManager $db,
        private ProductAdapterRegistry $adapters,
    ) {}

    public function create(Tenant $tenant, Product|string $product): ProductTenant
    {
        $product = $product instanceof Product ? $product : Product::where('slug', $product)->firstOrFail();
        if ($product->is_platform || $product->is_related_repository || ! $product->is_tenant_product) {
            throw ValidationException::withMessages(['product' => 'Produk ini bukan produk tenant POS yang dapat diprovisioning.']);
        }
        $existing = ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $product->getKey())->first();
        if ($existing) {
            return $existing;
        }
        if (! $this->adapters->available($product)) {
            throw ValidationException::withMessages([
                'product' => 'Adapter produk '.$product->name.' belum tersedia: migrasi produk belum dipasang di host SAAS CORE. Lihat docs/SAAS_CORE/PRODUCT_TENANT_ARCHITECTURE.md.',
            ]);
        }

        return DB::connection('central')->transaction(function () use ($tenant, $product) {
            $server = TenantDatabaseServer::where('active', true)->orderByDesc('is_default')->first();
            if (! $server && ! $this->db->isSqliteMode()) {
                throw ValidationException::withMessages(['server' => 'Belum ada database server aktif.']);
            }
            $hash = substr(md5($tenant->getKey().':'.$product->getKey().':'.config('app.key')), 0, 16);
            $dbName = 'pt_'.substr(preg_replace('/[^a-z0-9]/', '', $product->slug), 0, 12).'_'.$hash;
            $dbUser = 'pt_'.substr($hash, 0, 12).'_user';
            $dbPass = Str::random(32);
            $slug = $tenant->slug.'-'.$product->slug;
            $i = 1;
            while (ProductTenant::where('slug', $slug)->exists()) {
                $slug = $tenant->slug.'-'.$product->slug.'-'.(++$i);
            }

            $pt = ProductTenant::create([
                'tenant_id' => $tenant->getKey(),
                'product_id' => $product->getKey(),
                'slug' => $slug,
                'name' => $tenant->company_name.' — '.$product->name,
                'database_server_id' => $server?->getKey(),
                'database_name' => $dbName,
                'database_username_enc' => Crypt::encryptString($dbUser),
                'database_password_enc' => Crypt::encryptString($dbPass),
                'status' => 'pending',
                'health_status' => 'unknown',
                'api_base_url' => $product->api_base_path,
                'app_url' => $product->app_route,
                'metadata' => ['provisioning_mode' => 'isolated_product_database'],
            ]);
            $job = ProductTenantProvisioningJob::create(['product_tenant_id' => $pt->getKey(), 'status' => 'queued']);
            ProvisionProductTenantJob::dispatch($pt->getKey(), $job->getKey());

            return $pt;
        });
    }

    /** Daftarkan product tenant POS Retail legacy (company tenant DB yang sudah ada). */
    public function registerLegacyRetail(Tenant $tenant): ?ProductTenant
    {
        $retail = Product::where('slug', 'pos-retail')->first();
        if (! $retail) {
            return null;
        }
        $pt = ProductTenant::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'product_id' => $retail->getKey()],
            [
                'slug' => $tenant->slug.'-pos-retail',
                'name' => $tenant->company_name.' — '.$retail->name,
                'database_server_id' => $tenant->database_server_id,
                'database_name' => $tenant->database_name,
                'database_username_enc' => $tenant->database_username_enc,
                'database_password_enc' => $tenant->database_password_enc,
                'status' => $tenant->status === 'active' ? 'active' : 'pending',
                'health_status' => $tenant->status === 'active' ? 'ok' : 'unknown',
                'api_base_url' => $retail->api_base_path,
                'app_url' => $retail->app_route,
                'metadata' => ['legacy_shared_company_db' => true],
                'provisioned_at' => $tenant->provisioned_at,
            ]
        );

        if ($pt && $tenant->status === 'active' && $pt->status !== 'active') {
            $pt->update(['status' => 'active', 'health_status' => 'ok', 'provisioned_at' => $pt->provisioned_at ?? $tenant->provisioned_at ?? now(), 'last_error' => null]);
        }

        return $pt?->fresh();
    }

    public function retry(ProductTenant $productTenant, ?int $actorId = null): ProductTenantProvisioningJob
    {
        $job = ProductTenantProvisioningJob::create(['product_tenant_id' => $productTenant->getKey(), 'status' => 'queued']);
        ProvisionProductTenantJob::dispatch($productTenant->getKey(), $job->getKey());

        return $job;
    }

    public function provision(string $productTenantId, int $jobId): void
    {
        $pt = ProductTenant::with('product')->findOrFail($productTenantId);
        $job = ProductTenantProvisioningJob::findOrFail($jobId);
        $lock = cache()->lock('product-tenant-provision-'.$productTenantId, 600);
        if (! $lock->get()) {
            $this->log($jobId, 'lock', 'skipped', 'Provisioning lain sedang berjalan.');
            return;
        }
        try {
            $job->update(['status' => 'running', 'started_at' => now(), 'attempts' => $job->attempts + 1]);
            if ($pt->status === 'active') {
                $this->log($jobId, 'idempotent', 'ok', 'Product tenant sudah aktif; lewati.');
                $job->update(['status' => 'succeeded', 'finished_at' => now()]);
                return;
            }
            $pt->update(['status' => 'provisioning', 'last_error' => null]);
            $this->step($jobId, 'create_database', fn () => $this->createDatabase($pt));
            $this->step($jobId, 'migrate', fn () => $this->migrateProduct($pt));
            $this->step($jobId, 'bootstrap', fn () => $this->bootstrap($pt));
            $this->step($jobId, 'health_check', fn () => $this->healthCheck($pt, true));
            DB::connection('central')->transaction(function () use ($pt, $job) {
                $pt->update(['status' => 'active', 'provisioned_at' => now(), 'health_status' => 'ok', 'last_health_check_at' => now()]);
                $job->update(['status' => 'succeeded', 'finished_at' => now()]);
            });
            $this->log($jobId, 'activate', 'ok', 'Product tenant ACTIVE.');
        } catch (\Throwable $e) {
            $job->update(['status' => 'failed', 'last_error' => substr($e->getMessage(), 0, 2000), 'finished_at' => now()]);
            $pt->update(['status' => 'failed', 'last_error' => substr($e->getMessage(), 0, 2000)]);
            $this->log($jobId, 'failed', 'failed', substr($e->getMessage(), 0, 2000));
            $this->cleanupPartial($pt, $jobId);
            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function step(int $jobId, string $step, callable $fn): void
    {
        try {
            $fn();
            $this->log($jobId, $step, 'ok', null);
        } catch (\Throwable $e) {
            $this->log($jobId, $step, 'failed', substr($e->getMessage(), 0, 2000));
            throw $e;
        }
    }

    private function log(int $jobId, string $step, string $status, ?string $detail): void
    {
        ProductTenantProvisioningLog::create([
            'provisioning_job_id' => $jobId, 'step' => $step, 'status' => $status, 'detail' => $detail,
        ]);
    }

    private function checkIdentifier(string $v): void
    {
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $v)) {
            throw new \RuntimeException('Identifier SQL tidak aman: '.$v);
        }
    }

    private function createDatabase(ProductTenant $pt): void
    {
        $this->checkIdentifier($pt->database_name);
        if ($this->db->isSqliteMode()) {
            $path = TenantPaths::file($pt->database_name);
            if (file_exists($path)) {
                @unlink($path);
            }
            if (! is_dir(dirname($path))) {
                @mkdir(dirname($path), 0755, true);
            }
            touch($path);
            return;
        }
        $user = Crypt::decryptString($pt->database_username_enc);
        $pass = Crypt::decryptString($pt->database_password_enc);
        $this->checkIdentifier($user);
        $pdo = new \PDO(
            'mysql:host='.config('saas.provisioning.host').';port='.config('saas.provisioning.port'),
            config('saas.provisioning.username'),
            config('saas.provisioning.password'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
        $stmt = $pdo->prepare('CALL saas_central.saas_provision_tenant(?, ?, ?)');
        $stmt->execute([$pt->database_name, $user, $pass]);
        $stmt->closeCursor();
    }

    private function migrateProduct(ProductTenant $pt): void
    {
        $product = $pt->product;
        if (! $product) {
            throw new \RuntimeException('Produk tidak ditemukan.');
        }
        $path = $this->adapters->migrationsPath($product);
        $this->db->use($pt);
        try {
            $code = Artisan::call('migrate', [
                '--database' => 'product_tenant',
                '--path' => $path,
                '--realpath' => true,
                '--force' => true,
            ]);
            if ($code !== 0) {
                throw new \RuntimeException('Migrasi produk gagal: '.trim(Artisan::output()));
            }
            $ran = DB::connection('product_tenant')->table('migrations')->pluck('migration')->all();
            if (count($ran) === 0) {
                throw new \RuntimeException('Migrasi produk tidak menghasilkan tabel.');
            }
        } finally {
            $this->db->restore();
        }
        foreach ($ran as $m) {
            ProductTenantMigrationStatus::updateOrCreate(
                ['product_tenant_id' => $pt->getKey(), 'migration' => $m],
                ['status' => 'migrated', 'ran_at' => now(), 'last_error' => null]
            );
        }
    }

    private function bootstrap(ProductTenant $pt): void
    {
        $tenant = $pt->tenant;
        $product = $pt->product;
        $cfg = $this->adapters->configFor($product);
        $outletTable = $cfg['outlet_table'];
        $this->db->use($pt);
        try {
            $schema = DB::connection('product_tenant')->getSchemaBuilder();
            if ($schema->hasTable($outletTable)) {
                $exists = DB::connection('product_tenant')->table($outletTable)->count() > 0;
                if (! $exists) {
                    $code = 'PUSAT';
                    $i = 1;
                    while (DB::connection('product_tenant')->table($outletTable)->where('code', $code)->exists()) {
                        $code = 'PUSAT'.(++$i);
                    }
                    DB::connection('product_tenant')->table($outletTable)->insert([
                        'name' => ($tenant?->company_name ?? $pt->name).' — Pusat',
                        'code' => $code,
                        'active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            if ($schema->hasTable('users') && $tenant?->owner_email) {
                $exists = DB::connection('product_tenant')->table('users')->where('email', $tenant->owner_email)->exists();
                if (! $exists) {
                    $plain = Str::random(12);
                    $attrs = [
                        'name' => $tenant->owner_name ?: $tenant->company_name.' Owner',
                        'email' => $tenant->owner_email,
                        'password' => \Illuminate\Support\Facades\Hash::make($plain),
                        'role' => 'owner',
                        'active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $cols = $schema->getColumnListing('users');
                    $attrs = array_intersect_key($attrs, array_flip($cols));
                    DB::connection('product_tenant')->table('users')->insert($attrs);
                    try {
                        Mail::raw(
                            'Akun owner '.$pt->name.' aktif. Login dengan email ini dan password: '.$plain,
                            fn ($m) => $m->to($tenant->owner_email)->subject('Akun produk '.$product->name.' aktif')
                        );
                    } catch (\Throwable) {
                    }
                }
            }
        } finally {
            $this->db->restore();
        }
    }

    /** Jalankan migrasi produk yang belum diterapkan pada Product Tenant aktif. */
    public function migrateProductTenant(ProductTenant $pt): void
    {
        $this->migrateProduct($pt->fresh('product'));
    }

    public function healthCheck(ProductTenant $pt, bool $throw = false): bool
    {
        $product = $pt->product;
        $required = $product ? $this->adapters->configFor($product)['required_tables'] : ['users', 'outlets'];
        $ok = true;
        $missing = [];
        try {
            $this->db->use($pt);
            $schema = DB::connection('product_tenant')->getSchemaBuilder();
            foreach ($required as $table) {
                if (! $schema->hasTable($table)) {
                    $missing[] = $table;
                    $ok = false;
                }
            }
        } catch (\Throwable $e) {
            $ok = false;
            $missing[] = $e->getMessage();
        } finally {
            $this->db->restore();
        }
        $pt->update([
            'health_status' => $ok ? 'ok' : 'error',
            'last_health_check_at' => now(),
            'last_error' => $ok ? null : 'Tabel wajib hilang: '.implode(', ', $missing),
        ]);
        if (! $ok && $throw) {
            throw new \RuntimeException('Health check gagal: '.implode(', ', $missing));
        }

        return $ok;
    }

    private function cleanupPartial(ProductTenant $pt, int $jobId): void
    {
        try {
            if (! empty(($pt->metadata ?? [])['legacy_shared_company_db'])) {
                return;
            }
            if ($this->db->isSqliteMode()) {
                $path = TenantPaths::file($pt->database_name);
                if (file_exists($path)) {
                    @unlink($path);
                }
                $this->log($jobId, 'cleanup', 'ok', 'File sqlite parsial dihapus.');
                return;
            }
            $pdo = new \PDO(
                'mysql:host='.config('saas.provisioning.host').';port='.config('saas.provisioning.port'),
                config('saas.provisioning.username'),
                config('saas.provisioning.password'),
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );
            $stmt = $pdo->prepare('CALL saas_central.saas_drop_tenant(?)');
            $stmt->execute([$pt->database_name]);
            $stmt->closeCursor();
            $this->log($jobId, 'cleanup', 'ok', 'Database parsial di-drop.');
        } catch (\Throwable $e) {
            $this->log($jobId, 'cleanup', 'failed', substr($e->getMessage(), 0, 1000));
        }
    }
}
