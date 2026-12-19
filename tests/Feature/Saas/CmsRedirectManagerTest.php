<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRedirect;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;

class CmsRedirectManagerTest extends SaasTestCase
{
    public function test_admin_can_create_update_toggle_and_delete_public_redirects_with_hits_and_query(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/promo-lama', 'target_url' => '/harga/pos-retail', 'status_code' => 301, 'active' => 1,
        ])->assertSessionHas('success');
        $redirect = SaasRedirect::where('source_path', '/promo-lama')->firstOrFail();
        $this->assertTrue($redirect->active);
        $this->assertSame(301, $redirect->status_code);
        $this->assertTrue(SaasAuditLog::where('action', 'cms.redirect_created')->exists());

        // GET publik mengikuti redirect 301 + query string dipertahankan + hits bertambah.
        $this->get('/promo-lama?utm_source=ads')->assertRedirect('/harga/pos-retail?utm_source=ads')->assertStatus(301);
        $this->get('/promo-lama')->assertRedirect('/harga/pos-retail')->assertStatus(301);
        $this->assertSame(2, (int) $redirect->fresh()->hits);

        // Tampil di CMS.
        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk()
            ->assertSee('Redirect Manager', false)
            ->assertSee('/promo-lama', false)
            ->assertSee(route('saas.cms.redirects.update', $redirect->getKey()), false);

        // Update path, target, status, nonaktif -> tidak redirect (404).
        $this->actingAs($super, 'saas')->patch(route('saas.cms.redirects.update', $redirect->getKey()), [
            'source_path' => '/promo-baru', 'target_url' => 'https://contoh.id/landing', 'status_code' => 302, 'active' => 0,
        ])->assertSessionHas('success');
        $redirect->refresh();
        $this->assertSame('/promo-baru', $redirect->source_path);
        $this->assertSame(302, $redirect->status_code);
        $this->assertFalse($redirect->active);
        $this->get('/promo-lama')->assertNotFound();
        $this->get('/promo-baru')->assertNotFound();

        // Aktifkan kembali -> 302 ke URL eksternal.
        $this->actingAs($super, 'saas')->patch(route('saas.cms.redirects.update', $redirect->getKey()), [
            'source_path' => '/promo-baru', 'target_url' => 'https://contoh.id/landing', 'status_code' => 302, 'active' => 1,
        ])->assertSessionHas('success');
        $this->get('/promo-baru')->assertRedirect('https://contoh.id/landing')->assertStatus(302);

        // Hapus -> 404 dan audit.
        $this->actingAs($super, 'saas')->delete(route('saas.cms.redirects.destroy', $redirect->getKey()))->assertSessionHas('success');
        $this->assertNull(SaasRedirect::find($redirect->getKey()));
        $this->get('/promo-baru')->assertNotFound();
        $this->assertTrue(SaasAuditLog::where('action', 'cms.redirect_deleted')->exists());
    }

    public function test_redirect_validation_security_reserved_paths_duplicates_and_rbac(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        // Path sistem ditolak.
        foreach (['/saas/cms', '/api/v1/login', '/app', '/login', '/'] as $reserved) {
            $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
                'source_path' => $reserved, 'target_url' => '/harga', 'status_code' => 301, 'active' => 1,
            ])->assertSessionHasErrors('source_path');
        }
        // Target berbahaya / protocol-relative / sama dengan sumber / status invalid ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/promo', 'target_url' => 'javascript:alert(1)', 'status_code' => 301, 'active' => 1,
        ])->assertSessionHasErrors('target_url');
        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/promo', 'target_url' => '//evil.test/x', 'status_code' => 301, 'active' => 1,
        ])->assertSessionHasErrors('target_url');
        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/promo', 'target_url' => '/promo', 'status_code' => 301, 'active' => 1,
        ])->assertSessionHasErrors('target_url');
        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/promo', 'target_url' => '/harga', 'status_code' => 200, 'active' => 1,
        ])->assertSessionHasErrors('status_code');
        $this->assertSame(0, SaasRedirect::count());

        // Simpan valid, duplikat path ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => 'promo', 'target_url' => '/harga', 'status_code' => 301, 'active' => 1,
        ])->assertSessionHas('success');
        $this->assertSame('/promo', SaasRedirect::firstOrFail()->source_path);
        $this->actingAs($super, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/promo', 'target_url' => '/produk', 'status_code' => 302, 'active' => 1,
        ])->assertSessionHasErrors('source_path');

        // Viewer ditolak.
        $viewerRole = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'redirect.viewer@test.local', 'password' => 'password123',
            'saas_role_id' => $viewerRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->post(route('saas.cms.redirects.store'), [
            'source_path' => '/lain', 'target_url' => '/harga', 'status_code' => 301, 'active' => 1,
        ])->assertForbidden();
    }
}
