<?php

namespace Tests\Feature;

use App\Models\CmsArticle;
use App\Models\CmsBanner;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsFinalizeTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@cmsf.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        $r = \App\Models\Role::firstOrCreate(['slug' => 'kasir-cmsf'], ['name' => 'Kasir']);
        foreach (['pos-access', 'view-transaksi', 'view-inventori', 'view-operasional'] as $slug) {
            $p = \App\Models\Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => 'test']);
            $r->permissions()->syncWithoutDetaching([$p->id]);
        }
        $u = User::create([
            'name' => 'Kasir', 'email' => 'kasir@cmsf.test',
            'password' => 'password', 'role' => 'kasir-cmsf', 'active' => true,
        ]);
        $u->assignRole($r);

        return $u;
    }

    public function test_dashboard_dan_gate(): void
    {
        $this->get('/app/website')->assertRedirect('/login');
        $this->actingAs($this->kasir())->get('/app/website')->assertForbidden();
        $this->actingAs($this->owner())->get('/app/website')
            ->assertOk()
            ->assertSee('Dashboard Website', false)
            ->assertSee('/app/website/brand', false);
    }

    public function test_homepage_builder_hero_dan_cta(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());

        $this->put('/app/website/site', [
            'landing_hero_badge' => 'Baru',
            'landing_cta_primary_label' => 'Mulai',
            'landing_cta_primary_url' => '/docs',
            'landing_cta_secondary_label' => 'Demo',
            'landing_cta_secondary_url' => '/login',
            'landing_hero_image' => UploadedFile::fake()->image('hero.jpg'),
        ])->assertRedirect();

        $this->assertSame('Mulai', SystemSetting::getValue('landing_cta_primary_label'));
        $this->assertNotEmpty(SystemSetting::getValue('landing_hero_image'));

        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee('Mulai', false);
    }

    public function test_preview_draf_aman(): void
    {
        $this->actingAs($this->owner());
        $page = CmsPage::create(['title' => 'Rahasia', 'content' => 'draf-penting', 'status' => 'draft']);

        $this->get('/halaman/' . $page->slug)->assertNotFound();
        $this->get('/app/website/pages/' . $page->slug . '/pratinjau')
            ->assertOk()
            ->assertSee('draf-penting', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $article = CmsArticle::create(['title' => 'Berita Draf', 'content' => 'isi-rahasia', 'status' => 'draft']);
        $this->get('/artikel/' . $article->slug)->assertNotFound();
        $this->get('/app/website/articles/' . $article->slug . '/pratinjau')->assertOk()->assertSee('isi-rahasia', false);

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/app/website/pages/' . $page->slug . '/pratinjau')->assertRedirect('/login');
        $this->actingAs($this->kasir())->get('/app/website/pages/' . $page->slug . '/pratinjau')->assertForbidden();
    }

    public function test_media_multi_upload_filter_dan_alt(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());

        $this->post('/app/website/media', [
            'folder' => 'umum',
            'files' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect();
        $this->assertSame(2, CmsMedia::count());

        $m = CmsMedia::firstOrFail();
        $this->get('/app/website/media?type=image')->assertOk()->assertSee($m->filename, false);
        $this->get('/app/website/media?type=video')->assertOk()->assertDontSee($m->filename, false);

        $this->put('/app/website/media/' . $m->id, ['alt' => 'Foto produk'])->assertRedirect();
        $this->assertSame('Foto produk', $m->fresh()->alt);
    }

    public function test_menu_mengikuti_alur_bisnis(): void
    {
        $html = $this->actingAs($this->owner())->get('/app')->content();

        $pos = [];
        foreach (['/app/website', '/app/website/brand', '/app/website/license', '/app/website/site', '/app/website/banners', '/app/website/menus', '/app/website/pages', '/app/website/articles', '/app/website/media'] as $url) {
            $p = strpos($html, '"' . $url . '"');
            $this->assertNotFalse($p, "menu $url hilang");
            $pos[] = $p;
        }
        $sorted = $pos;
        sort($sorted);
        $this->assertSame($sorted, $pos, 'Urutan menu harus ikut alur bisnis (fondasi → homepage → konten).');
        $this->assertStringContainsString('Langkah 1', $html);
    }

    public function test_empty_state_memandu(): void
    {
        $this->actingAs($this->owner());
        $this->get('/app/website/pages')->assertOk()->assertSee('Langkah 1', false)->assertSee('Buat halaman pertama', false);
    }

    public function test_menu_dinamis_dirender_publik(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        // Tanpa menu: fallback statis tetap tampil (tidak pernah kosong).
        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee('Jelajahi Fitur', false);

        $menu = \App\Models\CmsMenu::create(['name' => 'Utama', 'location' => 'header']);
        $menu->items()->create(['label' => 'Katalog Spesial', 'url' => '/halaman/tentang', 'target' => '_self', 'sort_order' => 0, 'is_active' => true]);
        $menu->items()->create(['label' => 'Nonaktif', 'url' => '/x', 'target' => '_self', 'sort_order' => 1, 'is_active' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Katalog Spesial', false)
            ->assertDontSee('Nonaktif', false);
    }

    public function test_artikel_terkait_tampil(): void
    {
        $cat = \App\Models\CmsCategory::create(['name' => 'Promo', 'slug' => 'promo']);
        $this->actingAs($this->owner());
        \App\Models\CmsArticle::create(['title' => 'A1', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay(), 'category_id' => $cat->id]);
        $b = \App\Models\CmsArticle::create(['title' => 'A2', 'content' => 'y', 'status' => 'published', 'published_at' => now()->subDay(), 'category_id' => $cat->id]);

        $this->get('/artikel/a1')->assertOk()->assertSee('Artikel terkait', false)->assertSee('A2', false);
    }

    public function test_banner_cta_dan_form_rte(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/banners', [
            'title' => 'Promo', 'image' => 'cms/umum/promo.jpg', 'position' => 'hero',
            'cta_text' => 'Lihat Promo', 'link_url' => 'https://example.com/promo', 'is_published' => '1',
        ])->assertRedirect('/app/website/banners');
        $b = CmsBanner::firstOrFail();
        $this->assertSame('Lihat Promo', $b->cta_text);

        $this->get('/app/website/pages/baru')->assertOk()->assertSee('data-rte', false);
        $this->get('/app/website/articles/baru')->assertOk()->assertSee('data-rte', false);
        $this->get('/app/website/blog/baru')->assertOk()->assertSee('data-rte', false);
    }
}
