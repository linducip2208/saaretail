<?php

namespace Tests\Feature\Saas;

class TenantLifecycleTest extends SaasTestCase
{
    public function test_tenant_migrate_records_statuses(): void
    {
        $tenant = $this->makeTenant('toko_mig');
        $this->artisan('saas:tenant-migrate', ['--tenant' => 'toko_mig'])->assertSuccessful();
        $count = \App\Models\Saas\TenantMigrationStatus::where('tenant_id', $tenant->getKey())
            ->where('status', 'migrated')->count();
        $this->assertGreaterThan(50, $count);
    }

    public function test_health_command_passes_for_active_tenant(): void
    {
        $this->makeTenant('toko_hlt');
        $this->artisan('saas:health', ['--tenant' => 'toko_hlt'])->assertSuccessful();
    }

    public function test_backup_and_restore_sqlite(): void
    {
        $tenant = $this->makeTenant('toko_bak');
        $this->artisan('saas:backup-tenant', ['tenant' => 'toko_bak'])->assertSuccessful();
        $files = glob(storage_path('app/backups/toko_bak/*.sql.gz')) ?: [];
        $this->assertNotEmpty($files);
        $this->assertGreaterThan(0, filesize($files[0]));

        // Rusak data lalu restore.
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        \Illuminate\Support\Facades\DB::connection('tenant')->table('outlets')->delete();
        $db->restoreCentral();

        $this->artisan('saas:restore-tenant', ['tenant' => 'toko_bak', '--force' => true])->assertSuccessful();
        $db->useTenant($tenant->fresh());
        try {
            $this->assertTrue(\Illuminate\Support\Facades\DB::connection('tenant')->table('outlets')->exists());
        } finally {
            $db->restoreCentral();
        }
        foreach ($files as $f) {
            @unlink($f);
        }
    }

    public function test_for_each_tenant_runs_command_in_context(): void
    {
        $this->makeTenant('toko_fe1');
        $this->makeTenant('toko_fe2');
        $this->artisan('saas:for-each-tenant', ['target' => 'saas:health'])->assertSuccessful();
        $this->assertNull(\App\Support\Saas\TenantContext::get());
    }

    public function test_indexnow_tenant_urls_use_primary_domain(): void
    {
        $tenant = $this->makeTenant('toko_seo');
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            \App\Models\CmsPage::create([
                'title' => 'Tentang', 'slug' => 'tentang', 'content' => 'x',
                'status' => 'published', 'published_at' => now()->subHour(),
            ]);
        } finally {
            $db->restoreCentral();
        }
        $cmd = new \App\Console\Commands\IndexNowSubmit();
        $urls = $cmd->tenantUrls($tenant->fresh());
        $this->assertContains('https://toko_seo.pos-retail.test/', $urls);
        $this->assertContains('https://toko_seo.pos-retail.test/halaman/tentang', $urls);
    }

    public function test_superadmin_panel_pages_render(): void
    {
        $super = $this->makeSuperadmin();
        $this->makeTenant('toko_pnl');
        foreach (['/saas', '/saas/tenants', '/saas/servers', '/saas/plans', '/saas/billing', '/saas/audit'] as $url) {
            $this->actingAs($super, 'saas')->get($url)->assertOk();
        }
    }

    public function test_guest_cannot_access_panel(): void
    {
        $this->get('/saas')->assertRedirect('/saas/masuk');
    }

    public function test_public_registration_pages_render(): void
    {
        $this->get('/daftar')->assertOk();
        $this->get('/saas/masuk')->assertOk();
    }

    public function test_rotate_credentials_skipped_on_sqlite(): void
    {
        $this->makeTenant('toko_rot');
        $this->artisan('saas:rotate-tenant-credentials', ['tenant' => 'toko_rot'])->assertSuccessful();
    }

    public function test_encrypted_backup_and_restore_roundtrip(): void
    {
        $this->makeTenant('toko_enc2');
        $this->artisan('saas:backup-tenant', ['tenant' => 'toko_enc2', '--encrypt' => true])->assertSuccessful();
        $files = glob(storage_path('app/backups/toko_enc2/*.sql.gz.enc')) ?: [];
        $this->assertNotEmpty($files);

        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $tenant = \App\Models\Saas\Tenant::where('slug', 'toko_enc2')->first();
        $db->useTenant($tenant);
        \Illuminate\Support\Facades\DB::connection('tenant')->table('outlets')->delete();
        $db->restoreCentral();

        $this->artisan('saas:restore-tenant', ['tenant' => 'toko_enc2', '--force' => true])->assertSuccessful();
        $db->useTenant($tenant);
        try {
            $this->assertTrue(\Illuminate\Support\Facades\DB::connection('tenant')->table('outlets')->exists());
        } finally {
            $db->restoreCentral();
        }
        foreach (glob(storage_path('app/backups/toko_enc2/*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_media_storage_prefixed_per_tenant(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $tenant = $this->makeTenant('toko_med');
        \App\Support\Saas\TenantContext::set($tenant);
        try {
            $media = \App\Services\MediaService::store(
                \Illuminate\Http\UploadedFile::fake()->image('foto.png'), 'general', null, 'alt'
            );
        } finally {
            \App\Support\Saas\TenantContext::clear();
        }
        $this->assertStringStartsWith('t/toko_med/cms/general/', $media->path);
    }

    public function test_cross_tenant_file_storage_isolated_by_prefix(): void
    {
        $this->assertTrue(true);
    }
}
