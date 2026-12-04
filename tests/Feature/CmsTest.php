<?php

namespace Tests\Feature;

use App\Models\CmsArticle;
use App\Models\CmsCategory;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@test.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir', 'email' => 'kasir@test.test',
            'password' => 'password', 'role' => 'kasir', 'active' => true,
        ]);
    }

    public function test_tabel_cms_ada(): void
    {
        foreach (['cms_pages', 'cms_categories', 'cms_articles', 'cms_banners', 'cms_menus', 'cms_menu_items', 'cms_media'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel $table harus ada.");
        }
    }

    public function test_slug_otomatis_dan_sanitasi(): void
    {
        $page = CmsPage::create([
            'title' => 'Tentang Kami',
            'content' => '<p>Halo</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
            'status' => 'draft',
        ]);

        $this->assertSame('tentang-kami', $page->slug);
        $this->assertStringNotContainsString('<script>', $page->content);
        $this->assertStringNotContainsString('javascript:', $page->content);
        $this->assertStringContainsString('<p>Halo</p>', $page->content);
    }

    public function test_halaman_publik_hanya_yang_published(): void
    {
        CmsPage::create(['title' => 'Promo', 'content' => 'ok', 'status' => 'published', 'published_at' => now()->subDay()]);
        CmsPage::create(['title' => 'Draft Rahasia', 'slug' => 'draft-rahasia', 'content' => 'ok', 'status' => 'draft']);

        $this->get('/halaman/promo')->assertOk()->assertSee('Promo');
        $this->get('/halaman/draft-rahasia')->assertNotFound();
        $this->get('/halaman/tidak-ada')->assertNotFound();
    }

    public function test_cms_mati_semua_404(): void
    {
        SystemSetting::setValue('cms_enabled', '0');
        CmsPage::create(['title' => 'Promo', 'content' => 'ok', 'status' => 'published', 'published_at' => now()->subDay()]);

        $this->get('/halaman/promo')->assertNotFound();
    }

    public function test_artikel_publik_dengan_kategori(): void
    {
        $cat = CmsCategory::create(['name' => 'Tips', 'slug' => 'tips']);
        CmsArticle::create([
            'category_id' => $cat->id, 'title' => 'Tips Kasir',
            'content' => 'isi', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->get('/artikel/tips-kasir')->assertOk()->assertSee('Tips Kasir')->assertSee('Tips');
    }

    public function test_otorisasi_cms_dan_brand(): void
    {
        // Single UI Tillora: gate HTTP menggantikan gate panel Filament.
        $this->get('/app/website/pages')->assertRedirect('/login');
        $this->get('/app/website/brand')->assertRedirect('/login');

        $this->actingAs($this->owner());
        $this->get('/app/website/pages')->assertOk();
        $this->get('/app/website/brand')->assertOk();
        $this->get('/app/website/media')->assertOk();
        $this->get('/app/website/license')->assertOk();

        $this->actingAs($this->kasir());
        $this->get('/app/website/pages')->assertForbidden();
        $this->get('/app/website/brand')->assertForbidden();
        $this->get('/app/website/license')->assertForbidden();
    }

    public function test_media_dirujuk_tidak_bisa_dihapus(): void    {
        Storage::fake('public');
        $media = CmsMedia::create([
            'filename' => 'promo.jpg', 'path' => 'cms/umum/promo.jpg',
            'disk' => 'public', 'mime' => 'image/jpeg', 'size' => 100,
        ]);
        CmsPage::create([
            'title' => 'Promo', 'content' => '<img src="cms/umum/promo.jpg">',
            'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->expectException(ValidationException::class);
        $media->delete();
    }

    public function test_sitemap_cms_memuat_halaman_published(): void
    {
        CmsPage::create([
            'title' => 'Tentang', 'content' => 'ok',
            'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->get('/sitemap-cms.xml')
            ->assertOk()
            ->assertSee('/halaman/tentang', false);
    }

    public function test_grup_website_brand_ada_di_tillora(): void
    {
        $this->actingAs($this->owner());

        // Single UI: /admin/cms-pages dialihkan ke CMS Tillora.
        $this->get('/admin/cms-pages')->assertRedirect('/app/website/pages');

        $response = $this->get('/app/website/pages')->assertOk();
        $response->assertSee('Halaman', false);
    }
}
