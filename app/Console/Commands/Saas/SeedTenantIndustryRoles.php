<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use App\Services\Saas\TenantRbacService;
use Illuminate\Console\Command;

class SeedTenantIndustryRoles extends Command
{
    protected $signature = 'saas:rbac:seed-industry {--tenant= : Slug/id tenant tertentu; kosong = semua tenant}';

    protected $description = 'Sinkronkan template role industri ke database tenant (idempoten).';

    public function handle(TenantDatabaseManager $db, TenantRbacService $rbac): int
    {
        $key = trim((string) $this->option('tenant'));
        $query = Tenant::query();
        if ($key !== '') {
            $query->where('slug', $key)->orWhere('id', $key);
        }
        $tenants = $query->get();
        if ($tenants->isEmpty()) {
            $this->error('Tenant tidak ditemukan.');

            return self::FAILURE;
        }
        $done = 0;
        foreach ($tenants as $tenant) {
            $db->useTenant($tenant->fresh());
            try {
                $roles = $rbac->ensureIndustryRoles($tenant);
                $done++;
                $this->info($tenant->slug.': '.count($roles).' role industri disinkronkan.');
            } finally {
                $db->restoreCentral();
            }
        }
        $this->info("Selesai: {$done} tenant diproses.");

        return self::SUCCESS;
    }
}
