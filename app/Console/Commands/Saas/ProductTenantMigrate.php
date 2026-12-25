<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\ProductTenant;
use App\Services\Saas\ProductTenantProvisioner;
use Illuminate\Console\Command;

class ProductTenantMigrate extends Command
{
    protected $signature = 'saas:product-tenant-migrate {--slug= : Slug product tenant tertentu (kosong = semua yang active)}';

    protected $description = 'Jalankan migrasi produk pending pada database Product Tenant (mis. tabel interaksi obat Apotek).';

    public function handle(ProductTenantProvisioner $provisioner): int
    {
        $query = ProductTenant::with('product')->where('status', 'active');
        if ($slug = trim((string) $this->option('slug'))) {
            $query->where('slug', $slug);
        }
        $tenants = $query->orderBy('slug')->get();
        if ($tenants->isEmpty()) {
            $this->warn('Tidak ada product tenant aktif yang cocok.');

            return self::SUCCESS;
        }

        $failed = 0;
        foreach ($tenants as $pt) {
            try {
                $provisioner->migrateProductTenant($pt);
                $this->info('OK   '.$pt->slug.' ('.$pt->product?->slug.')');
            } catch (\Throwable $e) {
                $failed++;
                $this->error('FAIL '.$pt->slug.': '.$e->getMessage());
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
