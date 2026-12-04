<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Non-destructive seeder for CMS white label permissions.
 * Safe on existing installations (firstOrCreate, no truncation).
 * Run: php artisan db:seed --class=CmsPermissionSeeder
 */
class CmsPermissionSeeder extends Seeder
{
    private array $defs = [
        ['name' => 'Lihat Website', 'slug' => 'view-website', 'group' => 'website'],
        ['name' => 'Buat Website', 'slug' => 'create-website', 'group' => 'website'],
        ['name' => 'Edit Website', 'slug' => 'edit-website', 'group' => 'website'],
        ['name' => 'Hapus Website', 'slug' => 'delete-website', 'group' => 'website'],
        ['name' => 'Kelola Brand', 'slug' => 'brand-manage', 'group' => 'website'],
        ['name' => 'Kelola Lisensi', 'slug' => 'license-manage', 'group' => 'website'],
    ];

    private array $roleGrants = [
        'manager' => ['view-website', 'create-website', 'edit-website'],
        'admin' => ['view-website'],
    ];

    public function run(): void
    {
        foreach ($this->defs as $def) {
            Permission::firstOrCreate(['slug' => $def['slug']], $def);
        }

        foreach ($this->roleGrants as $roleSlug => $slugs) {
            $role = Role::where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }
            $ids = Permission::whereIn('slug', $slugs)->pluck('id')->all();
            $role->permissions()->syncWithoutDetaching($ids);
        }

        $this->command?->info('CMS permissions seeded.');
    }
}
