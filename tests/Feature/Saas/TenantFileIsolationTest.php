<?php

namespace Tests\Feature\Saas;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TenantFileIsolationTest extends SaasTestCase
{
    public function test_uploads_are_prefixed_per_tenant(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('toko_file');
        \App\Support\Saas\TenantContext::set($tenant->fresh());
        try {
            $path = \App\Support\Saas\TenantFiles::dir('products');
            $this->assertSame('t/toko_file/products', $path);
            $stored = UploadedFile::fake()->image('a.png')->store($path, 'public');
            $this->assertStringStartsWith('t/toko_file/products/', $stored);
            Storage::disk('public')->assertExists($stored);
        } finally {
            \App\Support\Saas\TenantContext::clear();
        }
    }

    public function test_uploads_without_context_keep_legacy_path(): void
    {
        Storage::fake('public');
        \App\Support\Saas\TenantContext::clear();
        $this->assertSame('products', \App\Support\Saas\TenantFiles::dir('products'));
    }

    public function test_api_product_upload_uses_tenant_prefix(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('toko_fileapi');
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $cat = \App\Models\Category::create(['name' => 'Umum', 'slug' => 'umum-'.uniqid(), 'active' => true]);
            $outlet = \App\Models\Outlet::first();
            $user = \App\Models\User::create([
                'name' => 'U', 'email' => 'up@toko.test', 'password' => bcrypt('password'),
                'role' => 'owner', 'active' => true,
            ]);
        } finally {
            $db->restoreCentral();
        }
        // Global + membership agar otoritas sesi lolos.
        $global = \App\Models\Saas\GlobalUser::create(['name' => 'U', 'email' => 'up@toko.test', 'password' => 'password', 'email_verified_at' => now()]);
        \App\Models\Saas\TenantMembership::create(['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey(), 'role' => 'owner', 'active' => true, 'accepted_at' => now()]);
        $this->post('/login', ['email' => 'up@toko.test', 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');

        $login = $this->withHeader('X-Tenant-Slug', 'toko_fileapi')->postJson('/api/v1/login', [
            'email' => 'up@toko.test', 'password' => 'password',
        ])->assertOk();
        $token = $login->json('token');
        $this->assertNotEmpty($token);

        $res = $this->withHeaders(['X-Tenant-Slug' => 'toko_fileapi', 'Authorization' => 'Bearer '.$token])->post('/api/v1/products', [
            'name' => 'Produk Foto', 'selling_price' => 10000, 'cost_price' => 5000,
            'outlet_id' => $outlet->getKey(), 'category_id' => $cat->getKey(),
            'image' => UploadedFile::fake()->image('foto.png'),
        ])->assertCreated()->json('data');
        $this->assertStringStartsWith('t/toko_fileapi/products/', $res['image'] ?? '');
    }
}
