<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Product;
use App\Services\Saas\ApplicationAuditService;
use App\Services\Saas\ProductRegistryService;
use Illuminate\Console\Command;

class AuditProducts extends Command
{
    protected $signature = 'saas:products:audit
        {--product= : Slug/kode produk tertentu}
        {--local-only : Hanya audit produk repository lokal (SAAS CORE & SAARetail)}';

    protected $description = 'Jalankan audit aplikasi berbasis bukti (source/tree GitHub read-only atau repository lokal).';

    public function handle(ApplicationAuditService $audits, ProductRegistryService $registry): int
    {
        $registry->ensureDefaults();
        $query = Product::orderBy('sort_order')->orderBy('name');
        if ($slug = $this->option('product')) {
            $query->where(fn ($q) => $q->where('slug', $slug)->orWhere('product_code', strtoupper($slug)));
        }
        if ($this->option('local-only')) {
            $query->whereIn('slug', ['saas-core', 'pos-retail']);
        }
        $products = $query->get();
        if ($products->isEmpty()) {
            $this->warn('Tidak ada produk yang cocok.');

            return self::SUCCESS;
        }
        $rows = [];
        foreach ($products as $product) {
            try {
                $audit = $audits->runRepositoryAudit($product, null);
                $rows[] = [
                    $product->slug,
                    $product->name,
                    $audit->overall_score ?? 'N/A',
                    $audit->overall_status,
                    $audit->categories()->where('status', '!=', 'not_audited')->count().'/'.count(ApplicationAuditService::CATEGORIES),
                    $audit->repository_commit_sha ? substr($audit->repository_commit_sha, 0, 7) : '-',
                ];
            } catch (\Throwable $e) {
                $rows[] = [$product->slug, $product->name, 'ERR', substr($e->getMessage(), 0, 60), '-', '-'];
            }
        }
        $this->table(['Slug', 'Produk', 'Skor', 'Status', 'Kategori diaudit', 'Commit'], $rows);

        return self::SUCCESS;
    }
}
