<?php

namespace Tests\Feature;

use App\Models\CmsBanner;
use App\Models\CmsCategory;
use App\Models\CmsMedia;
use App\Models\CmsMenu;
use App\Models\CmsPage;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\BrandService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CMS & brand lewat UI Tillora (/app/website/*) — cerminan panel Filament.
 */
class WebsiteAppTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@app.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir', 'email' => 'kasir@app.test',
            'password' => 'password', 'role' => 'kasir', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan_login(): void
    {
        $this->get('/app/website/brand')->assertRedirect('/login');
        $this->get('/app/website/pages')->assertRedirect('/login');
    }

    public function test_kasir_ditolak(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/app/website/brand')->assertForbidden();
        $this->get('/app/website/pages')->assertForbidden();
        $this->get('/app/website/license')->assertForbidden();
    }

    public function test_nav_website_hanya_untuk_berhak(): void
    {
        $this->actingAs($this->owner())->get('/app')
            ->assertOk()->assertSee('/app/website/brand', false);
        $this->actingAs($this->kasir())->get('/app')
            ->assertOk()->assertDontSee('/app/website/brand', false);
    }

    public function test_brand_update(): void
    {
        $this->actingAs($this->owner());

        $this->put('/app/website/brand', [
            'business_name' => 'Toko Uji',
            'legal_name' => 'PT Uji',
            'primary_color' => '#111111',
            'secondary_color' => '#222222',
            'accent_color' => '#333333',
            'contact_email' => 'halo@uji.test',
            'whatsapp' => '6281000000000',
            'address' => 'Jl. Uji',
            'socials_text' => 'Instagram|https://instagram.test/x',
        ])->assertRedirect();

        $this->assertSame('Toko Uji', SystemSetting::where('key', 'business_name')->whereNull('outlet_id')->value('value'));
        $this->assertSame('#111111', BrandService::color('primary_color'));

        $this->put('/app/website/brand', [
            'business_name' => 'X', 'primary_color' => 'salah',
            'secondary_color' => '#222222', 'accent_color' => '#333333',
        ])->assertSessionHasErrors('primary_color');
    }

    public function test_halaman_crud(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/pages', [
            'title' => 'Tentang Kami', 'content' => 'Halo',
            'status' => 'published', 'published_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('website.pages'));

        $page = CmsPage::where('slug', 'tentang-kami')->firstOrFail();
        $this->get('/halaman/tentang-kami')->assertOk();

        $this->put("/app/website/pages/{$page->slug}", [
            'title' => 'Tentang Kita', 'content' => 'Halo',
            'status' => 'draft',
        ])->assertRedirect(route('website.pages'));

        $this->get('/halaman/tentang-kami')->assertNotFound();

        $this->delete('/app/website/pages/tentang-kita')->assertRedirect(route('website.pages'));
        $this->assertSame(0, CmsPage::count());
    }

    public function test_artikel_dan_kategori(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/articles/kategori', ['name' => 'Promo'])
            ->assertRedirect();
        $cat = CmsCategory::where('slug', 'promo')->firstOrFail();

        $this->post('/app/website/articles', [
            'category_id' => $cat->id, 'title' => 'Promo Hebat',
            'content' => 'isi', 'status' => 'published',
            'published_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('website.articles'));

        $this->get('/artikel/promo-hebat')->assertOk()->assertSee('Promo');
    }

    public function test_banner_dan_menu(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/banners', [
            'title' => 'Promo', 'image' => 'cms/umum/p.jpg', 'position' => 'hero',
        ])->assertRedirect(route('website.banners'));
        $this->assertSame(1, CmsBanner::count());

        $this->post('/app/website/menus', ['name' => 'Footer', 'location' => 'footer'])
            ->assertRedirect();
        $menu = CmsMenu::where('location', 'footer')->firstOrFail();

        $this->post("/app/website/menus/{$menu->id}/item", [
            'label' => 'Kontak', 'url' => '/contact', 'target' => '_self', 'sort_order' => 0,
        ])->assertRedirect();
        $this->assertSame(1, $menu->items()->count());

        $item = $menu->items()->first();
        $this->delete("/app/website/menus/{$menu->id}/item/{$item->id}")->assertRedirect();
        $this->assertSame(0, $menu->items()->count());
    }

    public function test_media_upload_dan_hapus_aman(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());

        $this->post('/app/website/media', [
            'file' => UploadedFile::fake()->image('foto.jpg'),
            'folder' => 'umum', 'alt' => 'Foto',
        ])->assertRedirect();
        $media = CmsMedia::firstOrFail();

        CmsPage::create([
            'title' => 'P', 'content' => '<img src="'.$media->path.'">',
            'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->delete("/app/website/media/{$media->id}")
            ->assertSessionHasErrors();
        $this->assertSame(1, CmsMedia::count());
    }

    public function test_lisensi_dan_nonaktif(): void
    {
        config(['license.lock_file' => storage_path('app/testing-web-lock')]);
        @unlink(storage_path('app/testing-web-lock'));
        $this->actingAs($this->owner());

        $this->get('/app/website/license')->assertOk();

        $this->post('/app/website/license/nonaktif')->assertRedirect('/__pair');
        $this->assertDatabaseHas('audit_logs', ['action' => 'license.deactivate']);
    }
}
