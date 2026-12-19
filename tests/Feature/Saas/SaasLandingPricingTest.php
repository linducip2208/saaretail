<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\PlanAddon;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\SaasCmsCategory;
use App\Models\Saas\SaasCmsFaq;
use App\Models\Saas\SaasCmsMenu;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasCmsPost;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasLead;
use App\Services\Saas\TenantPlanService;

class SaasLandingPricingTest extends SaasTestCase
{
    public function test_cms_managed_landing_and_authoritative_pricing(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        app(TenantPlanService::class)->ensureDefaults();
        SaasCmsSetting::updateOrCreate(['key' => 'saas_landing_enabled'], ['value' => '1']);
        SaasCmsSetting::updateOrCreate(['key' => 'landing_title'], ['value' => 'Judul Landing CMS']);
        SaasCmsSetting::updateOrCreate(['key' => 'landing_subtitle'], ['value' => 'Subjudul dari CMS']);
        PlanAddon::firstOrCreate(['code' => 'additional_outlet'], [
            'name' => 'Additional Outlet', 'description' => 'Penambahan cabang',
            'feature_key' => 'max_outlets', 'limit_value' => '1', 'price_monthly' => 0, 'active' => true,
        ]);
        SaasCmsFaq::create(['question' => 'Apakah DB terisolasi?', 'answer' => 'Ya, per tenant x produk.', 'active' => true, 'sort_order' => 1]);

        $this->get('/')->assertOk()
            ->assertSee('Judul Landing CMS', false)
            ->assertSee('Subjudul dari CMS', false)
            ->assertSee('POS Retail', false)->assertSee('POS RestO', false)
            ->assertSee('Starter', false)->assertSee('Growth', false)->assertSee('Business', false)->assertSee('Enterprise', false)
            ->assertSee('Hubungi Kami', false)
            ->assertSee('Additional Outlet', false)
            ->assertSee('Apakah DB terisolasi?', false)
            ->assertSee('/daftar', false)
            // Struktur wajib mockup SAAS CORE.
            ->assertSee('6 Aplikasi Bisnis dalam Satu Ekosistem', false)
            ->assertSee('Isolasi Penuh untuk Keamanan &amp; Privasi Data', false)
            ->assertSee('Solusi Lengkap untuk Pertumbuhan Bisnis Anda', false)
            ->assertSee('Grow Your', false)
            ->assertSee('Lihat Demo', false)
            ->assertSee('Berlangganan Newsletter', false);

        // Harga berasal dari ProductPlan, bukan hardcode view.
        $this->get('/harga/pos-retail')->assertOk()->assertSee('Rp99.000', false);
        $this->get('/harga/pos-resto')->assertOk()->assertSee('Rp149.000', false);
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update(['price_monthly' => 123000]);
        $this->get('/harga/pos-retail')->assertOk()->assertSee('Rp123.000', false)->assertDontSee('Rp99.000', false);

        // Produk page & draft protection.
        $this->get('/produk/pos-retail')->assertOk()->assertSee('POS Retail', false);
        $this->get('/produk/tidak-terdaftar')->assertNotFound();
    }

    public function test_landing_disabled_keeps_legacy_marketing_and_admin_cms_can_toggle_landing_settings(): void
    {
        $this->get('/')->assertOk()->assertSee('POS Retail', false)->assertDontSee('Judul Landing CMS', false);

        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->post(route('saas.cms.settings.update'), [
            'settings' => [
                'saas_landing_enabled' => '1',
                'landing_title' => 'Headline dari Admin CMS',
                'landing_subtitle' => 'Subtitle admin',
                'landing_meta_title' => 'SEO Landing Admin',
            ],
        ])->assertSessionHas('success');
        $this->assertSame('1', SaasCmsSetting::where('key', 'saas_landing_enabled')->value('value'));
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Headline dari Admin CMS', false)->assertSee('SEO Landing Admin', false);
    }

    public function test_product_pages_cms_menus_static_pages_and_scoped_addons(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        // Seeder mengaktifkan landing SAAS CORE; seluruh produk registry tampil.
        $this->get('/')->assertOk()
            ->assertSee('SAAS CORE', false)->assertSee('POS Retail', false)
            ->assertSee('POS RestO', false)->assertSee('POS Apotek', false)
            ->assertSee('Platform', false);
        $this->get('/produk')->assertOk()->assertSee('Ekosistem Produk', false)
            ->assertSee('6 Aplikasi Bisnis dalam Satu Ekosistem', false)
            ->assertSee(route('saas.product', ['slug' => 'pos-laundry']), false);
        $this->get('/produk/pos-resto')->assertOk()
            ->assertSee('POS RestO', false)
            ->assertSee('Restaurant Workflows', false)
            ->assertSee('Floor plan &amp; area', false);
        $this->get('/produk/saas-core')->assertOk()->assertSee('SAAS CORE', false);
        $this->get('/harga/tidak-ada')->assertNotFound();

        // Halaman CMS published tampil; draft dan jadwal masa depan tidak bocor.
        SaasCmsPage::create([
            'slug' => 'tentang', 'title' => 'Tentang Perusahaan', 'content' => '<p>Visi CMS resmi SAAS CORE.</p>',
            'status' => 'published', 'published_at' => now()->subHour(), 'template' => 'default',
        ]);
        SaasCmsPage::create([
            'slug' => 'fitur', 'title' => 'Fitur Draft', 'content' => '<p>Rahasia draft</p>', 'status' => 'draft',
        ]);
        $this->get('/tentang')->assertOk()->assertSee('Visi CMS resmi SAAS CORE', false);
        $this->get('/fitur')->assertOk()->assertDontSee('Rahasia draft', false);

        // Menu CMS menggantikan menu bawaan navigation publik.
        $menu = SaasCmsMenu::create(['key' => 'main', 'name' => 'Menu Publik', 'active' => true]);
        $menu->items()->create(['label' => 'Karier SAAS', 'url' => '/tentang', 'sort_order' => 1, 'active' => true, 'target' => '_self']);
        $this->get('/')->assertOk()->assertSee('Karier SAAS', false);

        // Add-on dibatasi produk tujuan, bukan hardcode dan bukan global.
        PlanAddon::create([
            'code' => 'resto_extra_outlet', 'name' => 'Resto Extra Outlet', 'product_slug' => 'pos-resto',
            'feature_key' => 'max_outlets', 'limit_value' => '1', 'price_monthly' => 15000, 'active' => true,
        ]);
        $this->get('/harga/pos-retail')->assertOk()->assertDontSee('Resto Extra Outlet', false);
        $this->get('/harga/pos-resto')->assertOk()->assertSee('Resto Extra Outlet', false)
            ->assertSee('Rp15.000/bln', false);
    }

    public function test_contact_form_saves_cms_lead_and_honeypot_blocks_spam(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        $this->get('/kontak')->assertOk()->assertSee('Hubungi Tim SAAS CORE', false);
        $this->post('/kontak', [
            'name' => 'Rina', 'email' => 'RINA@contoh.id', 'phone' => '08123', 'company' => 'PT Maju',
            'message' => 'Ingin demo multi-cabang', 'product_slug' => 'pos-retail',
        ])->assertRedirect(route('saas.page', ['slug' => 'kontak']))->assertSessionHas('success');
        $lead = SaasLead::firstOrFail();
        $this->assertSame('rina@contoh.id', $lead->email);
        $this->assertSame('website-kontak', $lead->source);
        $this->assertSame('new', $lead->status);
        $this->assertStringContainsString('Produk diminati: pos-retail', (string) $lead->message);

        // Honeypot: sukses di permukaan, tidak menyimpan lead.
        $this->post('/kontak', [
            'name' => 'Bot', 'email' => 'bot@contoh.id', 'message' => 'spam', 'website' => 'http://spam.example',
        ])->assertRedirect(route('saas.page', ['slug' => 'kontak']))->assertSessionHas('success');
        $this->assertSame(1, SaasLead::count());

        // Validasi email.
        $this->post('/kontak', ['name' => 'Tanpa Email', 'email' => 'bukan-email'])
            ->assertSessionHasErrors('email');
        $this->assertSame(1, SaasLead::count());
    }

    public function test_public_insights_show_only_published_posts_and_increment_views(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $category = SaasCmsCategory::create(['slug' => 'bisnis', 'name' => 'Bisnis', 'active' => true]);
        $published = SaasCmsPost::create([
            'category_id' => $category->getKey(), 'slug' => 'strategi-retail', 'title' => 'Strategi Retail 2027',
            'excerpt' => 'Ringkasan strategi', 'content' => '<p>Isi artikel resmi.</p>', 'tags' => ['retail'],
            'status' => 'published', 'published_at' => now()->subHour(), 'meta_title' => 'SEO Strategi Retail',
        ]);
        SaasCmsPost::create([
            'slug' => 'draft-rahasia', 'title' => 'Draft Rahasia', 'content' => 'x', 'status' => 'draft',
        ]);
        SaasCmsPost::create([
            'slug' => 'masa-depan', 'title' => 'Masa Depan', 'content' => 'x', 'status' => 'scheduled',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/wawasan')->assertOk()
            ->assertSee('Strategi Retail 2027', false)
            ->assertDontSee('Draft Rahasia', false)
            ->assertDontSee('Masa Depan', false);
        $this->get('/wawasan/strategi-retail')->assertOk()
            ->assertSee('SEO Strategi Retail', false)
            ->assertSee('Isi artikel resmi.', false);
        $this->assertSame(1, (int) $published->fresh()->views);
        $this->get('/wawasan/draft-rahasia')->assertNotFound();
        $this->get('/wawasan/masa-depan')->assertNotFound();
    }

    public function test_newsletter_footer_form_saves_lead_once_and_validates_email(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        $this->post('/newsletter', ['email' => 'Newsletter@contoh.id'])
            ->assertRedirect(route('home').'#newsletter')->assertSessionHas('newsletter_success');
        $lead = SaasLead::where('source', 'website-newsletter')->firstOrFail();
        $this->assertSame('newsletter@contoh.id', $lead->email);
        $this->assertSame('new', $lead->status);

        // Email sama tidak membuat duplikat lead newsletter.
        $this->post('/newsletter', ['email' => 'newsletter@contoh.id'])->assertSessionHas('newsletter_success');
        $this->assertSame(1, SaasLead::where('source', 'website-newsletter')->count());

        $this->post('/newsletter', ['email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->assertSame(1, SaasLead::where('source', 'website-newsletter')->count());
    }

    public function test_pricing_cta_register_preselects_product_plan_cycle_and_persists_cycle(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        $this->get('/daftar?product=pos-resto&plan=pro&cycle=yearly')->assertOk()
            ->assertSee('value="pos-resto" selected', false)
            ->assertSee('value="pro" selected', false)
            ->assertSee('value="yearly" selected', false)
            ->assertSee('POS RestO', false);

        $this->post('/daftar', [
            'company_name' => 'Resto Nusantara', 'slug' => 'resto_nusantara',
            'owner_name' => 'Chef Nusa', 'owner_email' => 'chef@nusantara.test',
            'password' => 'rahasia123', 'plan_slug' => 'pro', 'product_slug' => 'pos-resto',
            'billing_cycle' => 'yearly',
        ])->assertOk();

        $tenant = \App\Models\Saas\Tenant::where('slug', 'resto_nusantara')->firstOrFail();
        $this->assertSame('yearly', $tenant->activeSubscription?->billing_cycle);
        $product = \App\Models\Saas\Product::where('slug', 'pos-resto')->firstOrFail();
        $entitlement = \App\Models\Saas\TenantProductEntitlement::where('tenant_id', $tenant->getKey())
            ->where('product_id', $product->getKey())->first();
        $this->assertNotNull($entitlement);
        $this->assertSame('enabled', $entitlement->status);
    }

    public function test_admin_can_assign_addon_to_product_and_invalid_product_rejected(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.plans.addons.store'), [
            'code' => 'retail_extra_user', 'product_slug' => 'pos-retail', 'name' => 'Retail Extra User',
            'feature_key' => 'max_users', 'limit_value' => '1', 'price_monthly' => 25000,
        ])->assertSessionHas('success');
        $addon = PlanAddon::where('code', 'retail_extra_user')->firstOrFail();
        $this->assertSame('pos-retail', $addon->product_slug);

        $this->actingAs($super, 'saas')->post(route('saas.plans.addons.store'), [
            'code' => 'invalid_product_addon', 'product_slug' => 'produk-tidak-ada', 'name' => 'Invalid',
            'feature_key' => 'max_users', 'price_monthly' => 10000,
        ])->assertSessionHasErrors('product_slug');
        $this->assertFalse(PlanAddon::where('code', 'invalid_product_addon')->exists());
    }
}
