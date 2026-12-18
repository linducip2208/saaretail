<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasCmsBanner;
use App\Models\Saas\SaasCmsCategory;
use App\Models\Saas\SaasCmsFaq;
use App\Models\Saas\SaasCmsMedia;
use App\Models\Saas\SaasCmsMenu;
use App\Models\Saas\SaasCmsMenuItem;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasCmsPost;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasCmsTestimonial;
use App\Models\Saas\SaasLead;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantProvisioner;

class CmsPlatformTest extends SaasTestCase
{
    public function test_admin_cms_crud_sanitization_and_audit(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk()
            ->assertSee('CMS &amp; Marketing Center', false)->assertSee('Menu Builder', false)->assertSee('Media Library', false);

        // Kategori.
        $this->actingAs($super, 'saas')->post(route('saas.cms.categories.store'), [
            'name' => 'Berita Produk', 'slug' => 'berita', 'description' => 'Update produk', 'sort_order' => 1,
        ])->assertSessionHas('success');
        $category = SaasCmsCategory::where('slug', 'berita')->firstOrFail();
        $this->assertTrue($category->active);

        // Artikel dengan HTML berbahaya -> disanitasi, tags dinormalisasi.
        $this->actingAs($super, 'saas')->post(route('saas.cms.posts.store'), [
            'title' => 'Peluncuran Multi Produk', 'slug' => 'peluncuran-multi',
            'category_id' => $category->getKey(),
            'excerpt' => 'Ringkasan', 'content' => '<p>Halo</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">klik</a>',
            'tags' => 'saas, pos ,saas', 'status' => 'published', 'featured' => 1,
            'meta_title' => 'Peluncuran', 'meta_description' => 'Desc', 'author_name' => 'Admin',
        ])->assertSessionHas('success');
        $post = SaasCmsPost::where('slug', 'peluncuran-multi')->firstOrFail();
        $this->assertStringNotContainsString('<script', $post->content);
        $this->assertStringNotContainsString('onerror', $post->content);
        $this->assertStringNotContainsString('javascript:', $post->content);
        $this->assertSame(['saas', 'pos'], $post->tags);
        $this->assertTrue($post->featured);
        $this->assertNotNull($post->published_at);

        // Slug duplikat dibuat unik otomatis.
        $this->actingAs($super, 'saas')->post(route('saas.cms.posts.store'), [
            'title' => 'Peluncuran Multi Produk', 'slug' => 'peluncuran-multi', 'status' => 'draft',
        ])->assertSessionHas('success');
        $this->assertSame(2, SaasCmsPost::where('slug', 'like', 'peluncuran-multi%')->count());

        // Update + delete.
        $this->actingAs($super, 'saas')->patch(route('saas.cms.posts.update', $post->getKey()), [
            'title' => 'Peluncuran Diperbarui', 'category_id' => $category->getKey(), 'content' => '<p>Update</p>',
            'status' => 'draft', 'tags' => 'baru',
        ])->assertSessionHas('success');
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($post->fresh()->published_at);
        $this->assertSame(['baru'], $post->fresh()->tags);

        // Halaman dengan template + scheduled.
        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.store'), [
            'title' => 'Tentang Kami', 'slug' => 'tentang', 'template' => 'landing',
            'content' => '<p>Tentang</p>', 'status' => 'scheduled', 'published_at' => now()->addDay()->toDateTimeString(),
            'show_in_menu' => 1, 'sort_order' => 2,
        ])->assertSessionHas('success');
        $page = SaasCmsPage::where('slug', 'tentang')->firstOrFail();
        $this->assertSame('scheduled', $page->status);
        $this->assertTrue($page->show_in_menu);
        $this->assertSame('landing', $page->template);

        // FAQ.
        $this->actingAs($super, 'saas')->post(route('saas.cms.faqs.store'), [
            'category' => 'Umum', 'question' => 'Apa itu SAAS CORE?', 'answer' => 'Platform multi produk.', 'sort_order' => 1,
        ])->assertSessionHas('success');
        $faq = SaasCmsFaq::firstOrFail();
        $this->actingAs($super, 'saas')->patch(route('saas.cms.faqs.update', $faq->getKey()), [
            'category' => 'Umum', 'question' => 'Apa itu SAAS CORE?', 'answer' => 'Jawaban baru.',
        ])->assertSessionHas('success');
        $this->assertFalse($faq->fresh()->active);

        // Testimonial.
        $this->actingAs($super, 'saas')->post(route('saas.cms.testimonials.store'), [
            'name' => 'Budi', 'role' => 'Owner', 'company' => 'Toko Budi', 'quote' => 'Mantap', 'rating' => 5,
        ])->assertSessionHas('success');
        $testimonial = SaasCmsTestimonial::firstOrFail();
        $this->assertSame(5, $testimonial->rating);

        // Menu + item + validasi parent beda menu.
        $this->actingAs($super, 'saas')->post(route('saas.cms.menus.store'), ['key' => 'main', 'name' => 'Menu Utama'])->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.cms.menus.store'), ['key' => 'footer', 'name' => 'Footer'])->assertSessionHas('success');
        $main = SaasCmsMenu::where('key', 'main')->firstOrFail();
        $footer = SaasCmsMenu::where('key', 'footer')->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.cms.menu-items.store'), [
            'menu_id' => $main->getKey(), 'label' => 'Produk', 'url' => '/produk', 'sort_order' => 1,
        ])->assertSessionHas('success');
        $parent = SaasCmsMenuItem::firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.cms.menu-items.store'), [
            'menu_id' => $footer->getKey(), 'parent_id' => $parent->getKey(), 'label' => 'Anak', 'url' => '/anak',
        ])->assertSessionHasErrors('parent_id');
        $this->actingAs($super, 'saas')->post(route('saas.cms.menu-items.store'), [
            'menu_id' => $main->getKey(), 'parent_id' => $parent->getKey(), 'label' => 'Retail', 'url' => '/produk/retail',
        ])->assertSessionHas('success');
        // URL javascript ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.cms.menu-items.store'), [
            'menu_id' => $main->getKey(), 'label' => 'Jahat', 'url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('url');
        $this->assertSame(2, SaasCmsMenuItem::where('menu_id', $main->getKey())->count());

        // Media URL + settings + banner.
        $this->actingAs($super, 'saas')->post(route('saas.cms.media.store'), [
            'url' => 'https://cdn.contoh.id/gambar.png', 'alt' => 'Gambar',
        ])->assertSessionHas('success');
        $this->assertSame(1, SaasCmsMedia::count());
        $this->actingAs($super, 'saas')->post(route('saas.cms.settings.update'), [
            'settings' => ['site_name' => 'SAAS CORE', 'contact_email' => 'halo@contoh.id'],
        ])->assertSessionHas('success');
        $this->assertSame('SAAS CORE', SaasCmsSetting::where('key', 'site_name')->value('value'));
        $this->actingAs($super, 'saas')->post(route('saas.cms.banners.store'), [
            'title' => 'Promo', 'subtitle' => 'Diskon', 'position' => 1,
        ])->assertSessionHas('success');
        $this->assertSame(1, SaasCmsBanner::count());

        // Audit log tercatat.
        $this->assertTrue(\App\Models\Saas\SaasAuditLog::where('action', 'cms.post_created')->exists());
        $this->assertTrue(\App\Models\Saas\SaasAuditLog::where('action', 'cms.menu_item_created')->exists());

        // Hapus.
        $this->actingAs($super, 'saas')->delete(route('saas.cms.posts.destroy', $post->getKey()))->assertSessionHas('success');
        $this->assertNull($post->fresh());
    }

    public function test_public_cms_api_filters_visibility_views_and_sitemap(): void
    {
        $cat = SaasCmsCategory::create(['slug' => 'produk', 'name' => 'Produk', 'active' => true]);
        $cat2 = SaasCmsCategory::create(['slug' => 'acara', 'name' => 'Acara', 'active' => false]);
        $published = SaasCmsPost::create([
            'category_id' => $cat->getKey(), 'slug' => 'artikel-published', 'title' => 'Artikel Published',
            'excerpt' => 'Ringkasan', 'content' => '<p>Isi</p>', 'tags' => ['retail', 'saas'],
            'status' => 'published', 'published_at' => now()->subHour(), 'featured' => true,
        ]);
        SaasCmsPost::create([
            'category_id' => $cat->getKey(), 'slug' => 'artikel-draft', 'title' => 'Draft', 'content' => 'x',
            'status' => 'draft',
        ]);
        SaasCmsPost::create([
            'category_id' => $cat->getKey(), 'slug' => 'artikel-future', 'title' => 'Future', 'content' => 'x',
            'status' => 'scheduled', 'published_at' => now()->addDay(),
        ]);
        SaasCmsPage::create(['slug' => 'halaman-publik', 'title' => 'Halaman Publik', 'content' => '<p>Hi</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        SaasCmsPage::create(['slug' => 'halaman-draft', 'title' => 'Draft', 'content' => 'x', 'status' => 'draft']);
        SaasCmsFaq::create(['question' => 'Q1', 'answer' => 'A1', 'active' => true, 'sort_order' => 1]);
        SaasCmsFaq::create(['question' => 'Q2', 'answer' => 'A2', 'active' => false]);
        SaasCmsTestimonial::create(['name' => 'Sari', 'quote' => 'Bagus', 'rating' => 4, 'active' => true]);
        $menu = SaasCmsMenu::create(['key' => 'main', 'name' => 'Utama', 'active' => true]);
        $parent = SaasCmsMenuItem::create(['menu_id' => $menu->getKey(), 'label' => 'Produk', 'url' => '/produk', 'active' => true, 'sort_order' => 1]);
        SaasCmsMenuItem::create(['menu_id' => $menu->getKey(), 'parent_id' => $parent->getKey(), 'label' => 'Retail', 'url' => '/produk/retail', 'active' => true]);
        SaasCmsMenuItem::create(['menu_id' => $menu->getKey(), 'label' => 'Hidden', 'url' => '/hidden', 'active' => false]);
        SaasCmsSetting::create(['key' => 'site_name', 'value' => 'SAAS CORE']);
        SaasCmsSetting::create(['key' => 'secret_internal', 'value' => 'jangan-bocor']);

        $this->getJson('/api/core/v1/cms/posts')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'artikel-published')
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/core/v1/cms/posts?category=produk')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/core/v1/cms/posts?category=acara')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/core/v1/cms/posts?tag=retail')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/core/v1/cms/posts?tag=tidakada')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/core/v1/cms/posts?q=Published')->assertOk()->assertJsonCount(1, 'data');

        // Detail post menambah views; draft/future 404.
        $this->getJson('/api/core/v1/cms/posts/artikel-published')->assertOk()
            ->assertJsonPath('data.content', '<p>Isi</p>')->assertJsonPath('data.views', 1);
        $this->assertSame(1, (int) $published->fresh()->views);
        $this->getJson('/api/core/v1/cms/posts/artikel-draft')->assertNotFound();
        $this->getJson('/api/core/v1/cms/posts/artikel-future')->assertNotFound();

        // Halaman.
        $this->getJson('/api/core/v1/cms/pages/halaman-publik')->assertOk()->assertJsonPath('data.title', 'Halaman Publik');
        $this->getJson('/api/core/v1/cms/pages/halaman-draft')->assertNotFound();

        // Kategori aktif + count published.
        $this->getJson('/api/core/v1/cms/categories')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'produk')
            ->assertJsonPath('data.0.published_posts_count', 1);
        $this->getJson('/api/core/v1/cms/faqs')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/core/v1/cms/testimonials')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/core/v1/cms/menus/main')->assertOk()
            ->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.children.0.label', 'Retail');
        $this->getJson('/api/core/v1/cms/menus/tidakada')->assertNotFound();
        $this->getJson('/api/core/v1/cms/settings')->assertOk()
            ->assertJsonPath('data.site_name', 'SAAS CORE');
        $this->assertArrayNotHasKey('secret_internal', $this->getJson('/api/core/v1/cms/settings')->json('data'));
        $this->getJson('/api/core/v1/cms/sitemap')->assertOk()
            ->assertJsonCount(1, 'data.pages')->assertJsonCount(1, 'data.posts');
    }

    public function test_leads_pipeline_export_formula_protection_and_rbac(): void
    {
        // Lead publik.
        $this->postJson('/api/core/v1/leads', [
            'name' => '=HYPERLINK("http://evil")', 'email' => 'lead@contoh.id', 'company' => 'PT Maju', 'message' => 'Demo',
        ])->assertCreated()->assertJsonPath('data.status', 'new');
        $lead = SaasLead::firstOrFail();

        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/cms?lead_status=new&lead_q=Maju')->assertOk()->assertSee('PT Maju', false);
        $this->actingAs($super, 'saas')->patch(route('saas.cms.leads.update', $lead->getKey()), [
            'status' => 'contacted', 'notes' => 'Sudah dihubungi via WA',
        ])->assertSessionHas('success');
        $lead->refresh();
        $this->assertSame('contacted', $lead->status);
        $this->assertNotNull($lead->contacted_at);
        $this->assertSame('Sudah dihubungi via WA', $lead->notes);

        $csv = $this->actingAs($super, 'saas')->get(route('saas.cms.leads.export'));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString('contacted', $content);

        // RBAC: role tanpa cms.manage 403.
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true])->assertSuccessful();
        $role = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'cmsviewer@test.local', 'password' => 'password123',
            'saas_role_id' => $role->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->get('/saas/cms')->assertForbidden();
        $this->actingAs($viewer, 'saas')->get(route('saas.cms.leads.export'))->assertForbidden();
    }
}
