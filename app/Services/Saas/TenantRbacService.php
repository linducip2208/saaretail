<?php

namespace App\Services\Saas;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Saas\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Sinkronisasi template role industri ke database tenant aktif.
 * Assumes koneksi default sedang menunjuk DB tenant (dipanggil provisioning/command).
 */
class TenantRbacService
{
    public const PERMISSION_DEFS = [
        'view-master-data' => ['Lihat Master Data', 'master-data'],
        'create-master-data' => ['Buat Master Data', 'master-data'],
        'edit-master-data' => ['Edit Master Data', 'master-data'],
        'delete-master-data' => ['Hapus Master Data', 'master-data'],
        'view-transaksi' => ['Lihat Transaksi', 'transaksi'],
        'create-transaksi' => ['Buat Transaksi', 'transaksi'],
        'edit-transaksi' => ['Edit Transaksi', 'transaksi'],
        'delete-transaksi' => ['Hapus Transaksi', 'transaksi'],
        'view-pembelian' => ['Lihat Pembelian', 'pembelian'],
        'create-pembelian' => ['Buat Pembelian', 'pembelian'],
        'edit-pembelian' => ['Edit Pembelian', 'pembelian'],
        'delete-pembelian' => ['Hapus Pembelian', 'pembelian'],
        'view-finance' => ['Lihat Finance', 'finance'],
        'create-finance' => ['Buat Finance', 'finance'],
        'edit-finance' => ['Edit Finance', 'finance'],
        'view-inventori' => ['Lihat Inventori', 'inventori'],
        'create-inventori' => ['Buat Inventori', 'inventori'],
        'edit-inventori' => ['Edit Inventori', 'inventori'],
        'delete-inventori' => ['Hapus Inventori', 'inventori'],
        'view-operasional' => ['Lihat Operasional', 'operasional'],
        'create-operasional' => ['Buat Operasional', 'operasional'],
        'edit-operasional' => ['Edit Operasional', 'operasional'],
        'delete-operasional' => ['Hapus Operasional', 'operasional'],
        'view-laporan' => ['Lihat Laporan', 'laporan'],
        'export-laporan' => ['Export Laporan', 'laporan'],
        'view-marketing' => ['Lihat Marketing', 'marketing'],
        'view-website' => ['Lihat Website', 'website'],
        'view-sistem' => ['Lihat Sistem', 'sistem'],
        'create-sistem' => ['Buat Sistem', 'sistem'],
        'edit-sistem' => ['Edit Sistem', 'sistem'],
        'pos-access' => ['Akses POS Kasir', 'special'],
        'dashboard-access' => ['Akses Dashboard', 'special'],
    ];

    public function definitions(): array
    {
        return (array) config('saas_industry_roles.roles', []);
    }

    /** @return array<int, string> daftar slug role yang disinkronkan */
    public function ensureIndustryRoles(?Tenant $tenant = null): array
    {
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();
        if (! $schema->hasTable('roles') || ! $schema->hasTable('permissions')) {
            return [];
        }
        $permIds = [];
        foreach (self::PERMISSION_DEFS as $slug => [$name, $group]) {
            $perm = Permission::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'group' => $group, 'description' => 'Permission tenant SAAS CORE',
            ]);
            $permIds[$slug] = $perm->getKey();
        }
        $synced = [];
        foreach ($this->definitions() as $slug => $def) {
            $role = Role::firstOrCreate(['slug' => $slug], [
                'name' => $def['name'], 'description' => $def['description'] ?? null, 'is_system' => true,
            ]);
            $ids = array_values(array_filter(array_map(fn ($p) => $permIds[$p] ?? null, $def['permissions'] ?? [])));
            $role->permissions()->syncWithoutDetaching($ids);
            $synced[] = $slug;
        }

        return $synced;
    }

    /** @return array<string, array{name:string, permissions:array<int,string>}> */
    public function matrix(): array
    {
        $out = [];
        foreach ($this->definitions() as $slug => $def) {
            $out[$slug] = ['name' => $def['name'], 'description' => $def['description'] ?? null, 'permissions' => $def['permissions'] ?? []];
        }

        return $out;
    }
}
