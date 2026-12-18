<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\ProductTenantProvisioner;
use Illuminate\Console\Command;

class BackfillProductTenants extends Command
{
    protected $signature = 'saas:product-tenants:backfill {--tenant= : Slug/id tenant tertentu}';

    protected $description = 'Backfill Product Tenant POS Retail legacy untuk company tenant yang sudah ada.';

    public function handle(ProductTenantProvisioner $provisioner, ProductRegistryService $registry): int
    {
        $registry->ensureDefaults();
        $query = Tenant::query();
        if ($slug = $this->option('tenant')) {
            $query->where(fn ($q) => $q->where('id', $slug)->orWhere('slug', $slug));
        }
        $count = 0;
        foreach ($query->get() as $tenant) {
            $provisioner->registerLegacyRetail($tenant);
            // Tenant lama (sebelum registry/entitlement ada di DB central) juga
            // wajib mendapat entitlement POS Retail agar tidak terkena 403/402.
            $registry->grantDefaultForNewTenant($tenant->fresh());
            $count++;
        }
        $this->info("Backfill product tenant retail selesai: {$count} company tenant diproses. Total product tenant: ".ProductTenant::count());

        return self::SUCCESS;
    }
}
