<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Product;
use App\Services\Saas\GitHubRepositoryService;
use App\Services\Saas\ProductRegistryService;
use Illuminate\Console\Command;

class SyncProductRepositories extends Command
{
    protected $signature = 'saas:products:sync {--product= : Slug/kode produk tertentu}';

    protected $description = 'Sinkronisasi metadata repository GitHub (read-only) untuk produk terdaftar.';

    public function handle(GitHubRepositoryService $github, ProductRegistryService $registry): int
    {
        $registry->ensureDefaults();
        $slug = $this->option('product');
        $stats = $github->syncAll($slug);
        $this->info("Sync selesai: {$stats['synced']} diproses, {$stats['accessible']} accessible, {$stats['failed']} gagal/tidak dapat diakses.");

        return self::SUCCESS;
    }
}
