<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Services\Saas\ProductMediaIsolationService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;

class IsolateProductMedia extends Command
{
    protected $signature = 'saas:products:isolate-media {--tenant= : Slug atau ID tenant (company)}';

    protected $description = 'Salin foto produk/varian legacy ke folder terisolasi tenant/product tenant dan update path database.';

    public function handle(TenantDatabaseManager $db, ProductMediaIsolationService $service): int
    {
        $key = trim((string) $this->option('tenant'));
        if ($key === '') {
            $this->error('Opsi --tenant=slug/id wajib diisi.');

            return self::FAILURE;
        }
        $tenant = Tenant::where('slug', $key)->orWhere('id', $key)->first();
        if (! $tenant) {
            $this->error('Tenant tidak ditemukan: '.$key);

            return self::FAILURE;
        }
        if (! $tenant->database_name) {
            $this->error('Tenant belum memiliki database.');

            return self::FAILURE;
        }

        $db->useTenant($tenant->fresh());
        try {
            $stats = $service->isolateCurrentContext();
        } finally {
            $db->restoreCentral();
        }
        $this->info('Isolasi media selesai: '.json_encode($stats));

        return self::SUCCESS;
    }
}
