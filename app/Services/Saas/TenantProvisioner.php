<?php

namespace App\Services\Saas;

use App\Jobs\Saas\ProvisionTenantJob;
use App\Models\Saas\Plan;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantDatabaseConnection;
use App\Models\Saas\TenantDatabaseServer;
use App\Models\Saas\TenantDomain;
use App\Models\Saas\TenantProvisioningJob;
use App\Models\Saas\TenantStatus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantProvisioner
{
    public function __construct(
        private TenantDatabaseManager $db,
    ) {}

    public static function validSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9_]{2,31}$/', $slug);
    }

    /**
     * Membuat record tenant + domain + langganan trial, lalu dispatch job.
     * Idempoten terhadap slug/database_name ganda (validasi unik).
     */
    public function createTenant(string $companyName, string $slug, string $ownerEmail, ?string $planSlug = null, ?string $domain = null, string $billingCycle = 'monthly'): Tenant
    {
        $slug = strtolower(trim($slug));
        $billingCycle = in_array($billingCycle, ['monthly', 'quarterly', 'yearly'], true) ? $billingCycle : 'monthly';
        if (! self::validSlug($slug)) {
            throw ValidationException::withMessages(['slug' => 'Slug tidak valid (huruf kecil/angka/underscore, 3-32 karakter).']);
        }

        return DB::transaction(function () use ($companyName, $slug, $ownerEmail, $planSlug, $domain, $billingCycle) {
            if (Tenant::where('slug', $slug)->exists()) {
                throw ValidationException::withMessages(['slug' => 'Slug tenant sudah dipakai.']);
            }

            $server = TenantDatabaseServer::where('active', true)->orderByDesc('is_default')->first();
            if (! $server && ! $this->db->isSqliteMode()) {
                throw ValidationException::withMessages(['server' => 'Belum ada database server aktif.']);
            }

            $dbName = config('saas.tenant_db_prefix').$slug.'_'.substr(md5($slug.config('app.key')), 0, 6);
            $dbUser = 'rt_'.substr(md5($slug.config('app.key')), 0, 12).'_user';
            $dbPass = Str::random(32);

            /** @var Tenant $tenant */
            $tenant = Tenant::create([
                'company_name' => $companyName,
                'slug' => $slug,
                'owner_email' => $ownerEmail,
                'owner_name' => $companyName.' Owner',
                'database_server_id' => $server?->getKey(),
                'database_name' => $dbName,
                'database_username_enc' => Crypt::encryptString($dbUser),
                'database_password_enc' => Crypt::encryptString($dbPass),
                'status' => 'pending',
                'subscription_status' => 'trial',
            ]);

            $primaryDomain = $domain ?: $slug.'.'.config('saas.central_domain');
            TenantDomain::create(['tenant_id' => $tenant->getKey(), 'domain' => strtolower($primaryDomain), 'is_primary' => true, 'verified' => true]);

            TenantDatabaseConnection::create([
                'tenant_id' => $tenant->getKey(),
                'database_server_id' => $server?->getKey() ?? 0,
                'database_name' => $dbName,
                'username' => $dbUser,
            ]);

            TenantStatus::create(['tenant_id' => $tenant->getKey(), 'status' => 'pending', 'reason' => 'Tenant dibuat, menunggu provisioning.']);

            $plan = Plan::where('slug', $planSlug ?: config('saas.trial_plan_slug'))->where('active', true)->first();
            if ($plan) {
                Subscription::create([
                    'tenant_id' => $tenant->getKey(),
                    'plan_id' => $plan->getKey(),
                    'billing_cycle' => $billingCycle,
                    'status' => 'trial',
                    'trial_ends_at' => now()->addDays($plan->trial_days ?? config('saas.trial_days')),
                ]);
            }

            $job = TenantProvisioningJob::create(['tenant_id' => $tenant->getKey(), 'status' => 'queued']);
            ProvisionTenantJob::dispatch($tenant->getKey(), $job->getKey());

            return $tenant;
        });
    }

    /**
     * Menjalankan provisioning sinkron (dipakai job + admin retry).
     * Gagal = tenant TIDAK pernah diaktifkan; error tercatat per langkah.
     */
    public function provision(string $tenantId, int $jobId): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        $job = TenantProvisioningJob::findOrFail($jobId);

        $lock = cache()->lock('tenant-provision-'.$tenantId, 600);
        if (! $lock->get()) {
            $this->log($jobId, 'lock', 'skipped', 'Provisioning lain sedang berjalan untuk tenant ini.');
            return;
        }

        try {
            $job->update(['status' => 'running', 'started_at' => now(), 'attempts' => $job->attempts + 1]);

            // Idempotency: tenant yang sudah aktif tidak diproses ulang.
            if ($tenant->status === 'active') {
                $this->log($jobId, 'idempotent', 'ok', 'Tenant sudah aktif; lewati.');
                $job->update(['status' => 'succeeded', 'finished_at' => now()]);
                return;
            }

            $this->step($jobId, 'create_database', fn () => $this->createDatabase($tenant));
            $this->step($jobId, 'migrate', fn () => $this->migrateTenant($tenant));
            $this->step($jobId, 'seed', fn () => $this->seedTenant($tenant));
            $this->step($jobId, 'entitlements', fn () => app(ProductRegistryService::class)->grantDefaultForNewTenant($tenant));
            $this->step($jobId, 'product_tenant_retail', fn () => app(ProductTenantProvisioner::class)->registerLegacyRetail($tenant->fresh()));
            $this->step($jobId, 'health_check', fn () => $this->healthCheck($tenant));

            DB::transaction(function () use ($tenant, $job) {
                $tenant->update(['status' => 'active', 'provisioned_at' => now()]);
                TenantStatus::create(['tenant_id' => $tenant->getKey(), 'status' => 'active', 'reason' => 'Provisioning selesai.']);
                $job->update(['status' => 'succeeded', 'finished_at' => now()]);
            });
            app(ProductTenantProvisioner::class)->registerLegacyRetail($tenant->fresh());
            $this->log($jobId, 'activate', 'ok', 'Tenant ACTIVE.');
            try {
                app(NotificationService::class)->dispatch('tenant.provisioned', [
                    'tenant' => $tenant->fresh(),
                    'email' => $tenant->owner_email,
                    'title' => 'Tenant '.$tenant->company_name.' aktif',
                    'body' => 'Tenant Anda sudah aktif dan siap digunakan. Silakan login di halaman utama.',
                    'payload' => ['tenant_id' => $tenant->getKey()],
                ]);
            } catch (\Throwable) {
            }
        } catch (\Throwable $e) {
            $job->update(['status' => 'failed', 'last_error' => substr($e->getMessage(), 0, 2000), 'finished_at' => now()]);
            $this->log($jobId, 'failed', 'failed', substr($e->getMessage(), 0, 2000));
            $this->cleanupPartial($tenant, $jobId);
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
        \App\Models\Saas\TenantProvisioningLog::create([
            'provisioning_job_id' => $jobId, 'step' => $step, 'status' => $status, 'detail' => $detail,
        ]);
    }

    private function createDatabase(Tenant $tenant): void
    {
        // Identifier divalidasi di semua driver (fail-closed; cegah traversal).
        $this->checkIdentifier($tenant->database_name);
        if ($this->db->isSqliteMode()) {
            $path = \App\Support\Saas\TenantPaths::file($tenant->database_name);
            // Selalu mulai dari file segar: file basi (run ter-interrupt /
            // skema lama) membuat migrasi "table already exists" / kolom
            // hilang. Tenant aktif tak pernah sampai sini (idempotent di
            // provision()), jadi aman hapus file pending.
            if (file_exists($path)) {
                \Illuminate\Support\Facades\DB::purge('tenant');
                @unlink($path);
            }
            touch($path);
            return;
        }

        // Least-privilege: akun provisioning hanya boleh EXECUTE procedure
        // DEFINER root (docs/DATABASE_PER_TENANT.md). Kredensial tenant
        // dikirim sebagai bound param, bukan string SQL.
        $this->checkIdentifier($tenant->database_name);
        $user = Crypt::decryptString($tenant->database_username_enc);
        $pass = Crypt::decryptString($tenant->database_password_enc);
        $this->checkIdentifier($user);
        $this->checkIdentifier($user);
        $pdo = $this->provisionPdo();
        $stmt = $pdo->prepare('CALL saas_central.saas_provision_tenant(?, ?, ?)');
        $stmt->execute([$tenant->database_name, $user, $pass]);
        $stmt->closeCursor();
    }

    private function migrateTenant(Tenant $tenant): void
    {
        $this->db->useTenant($tenant);
        try {
            \Illuminate\Support\Facades\Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations',
                '--force' => true,
            ]);
            $out = trim(\Illuminate\Support\Facades\Artisan::output());
            $ran = DB::connection('tenant')->table('migrations')->pluck('migration')->all();
            if ($out === '' && count($ran) === 0) {
                throw new \RuntimeException('Migrasi tenant tidak menghasilkan tabel.');
            }
        } finally {
            $this->db->restoreCentral();
        }
        // Catat status di CENTRAL (default sudah dikembalikan).
        foreach ($ran as $m) {
            \App\Models\Saas\TenantMigrationStatus::updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'migration' => $m],
                ['status' => 'migrated', 'ran_at' => now(), 'last_error' => null]
            );
        }
    }

    private function seedTenant(Tenant $tenant): void
    {
        $ownerCreated = false;
        $this->db->useTenant($tenant);
        try {
            \Illuminate\Support\Facades\Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'Database\\Seeders\\RolePermissionSeeder',
                '--force' => true,
            ]);
            app(\App\Services\Saas\TenantRbacService::class)->ensureIndustryRoles($tenant);
            $outlet = DB::connection('tenant')->table('outlets')->first();
            if (! $outlet) {
                $outletId = DB::connection('tenant')->table('outlets')->insertGetId([
                    'name' => $tenant->company_name.' — Pusat',
                    'code' => 'PUSAT',
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $outletId = $outlet->id;
            }
            // Akun owner tenant (langkah 13): idempoten via email.
            if ($tenant->owner_email && ! DB::connection('tenant')->table('users')->where('email', $tenant->owner_email)->exists()) {
                $plain = \Illuminate\Support\Str::random(12);
                $userId = DB::connection('tenant')->table('users')->insertGetId([
                    'name' => $tenant->owner_name ?: $tenant->company_name.' Owner',
                    'email' => $tenant->owner_email,
                    'password' => \Illuminate\Support\Facades\Hash::make($plain),
                    'role' => 'owner',
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::connection('tenant')->table('user_outlet')->insert([
                    'user_id' => $userId, 'outlet_id' => $outletId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                // Mapping awal cabang -> produk retail.
                if (DB::connection('tenant')->getSchemaBuilder()->hasTable('outlet_products')) {
                    DB::connection('tenant')->table('outlet_products')->insertOrIgnore([
                        'outlet_id' => $outletId, 'product_slug' => 'pos-retail',
                        'active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                // Notifikasi aktivasi: email (log driver di dev) + audit central.
                try {
                    \Illuminate\Support\Facades\Mail::raw(
                        'Akun owner '.$tenant->company_name.' aktif. Login dengan email ini dan password: '.$plain,
                        fn ($m) => $m->to($tenant->owner_email)->subject('Akun tenant '.$tenant->company_name.' aktif')
                    );
                } catch (\Throwable) {
                }
                $ownerCreated = true;
            }
        } finally {
            $this->db->restoreCentral();
        }
        if ($ownerCreated) {
            \App\Models\Saas\SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(), 'action' => 'tenant.owner_created',
                'detail' => 'Owner '.$tenant->owner_email.' dibuat (password terkirim via email, tidak disimpan plaintext).',
            ]);
        }
    }

    private function healthCheck(Tenant $tenant): void
    {
        $this->db->useTenant($tenant);
        try {
            $users = DB::connection('tenant')->getSchemaBuilder()->hasTable('users');
            $orders = DB::connection('tenant')->getSchemaBuilder()->hasTable('orders');
            $products = DB::connection('tenant')->getSchemaBuilder()->hasTable('products');
            if (! ($users && $orders && $products)) {
                throw new \RuntimeException('Health check gagal: tabel inti tenant hilang.');
            }
        } finally {
            $this->db->restoreCentral();
        }
    }

    private function cleanupPartial(Tenant $tenant, int $jobId): void
    {
        try {
            if ($this->db->isSqliteMode()) {
                $path = \App\Support\Saas\TenantPaths::file($tenant->database_name);
                if (file_exists($path)) {
                    unlink($path);
                }
                $this->log($jobId, 'cleanup', 'ok', 'File sqlite parsial dihapus.');
                return;
            }
            $pdo = $this->provisionPdo();
            $stmt = $pdo->prepare('CALL saas_central.saas_drop_tenant(?)');
            $stmt->execute([$tenant->database_name]);
            $stmt->closeCursor();
            $this->log($jobId, 'cleanup', 'ok', 'Database parsial di-drop agar retry bersih.');
        } catch (\Throwable $e) {
            $this->log($jobId, 'cleanup', 'failed', substr($e->getMessage(), 0, 1000));
        }
    }

    private function provisionPdo(): \PDO
    {
        $pdo = new \PDO(
            'mysql:host='.config('saas.provisioning.host').';port='.config('saas.provisioning.port'),
            config('saas.provisioning.username'),
            config('saas.provisioning.password'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
        return $pdo;
    }

    private function checkIdentifier(string $v): void
    {
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $v)) {
            throw new \RuntimeException('Identifier SQL tidak aman: '.$v);
        }
    }
}
