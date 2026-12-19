<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsSetting;

class LandingCmsTemplateTest extends SaasTestCase
{
    public function test_admin_can_edit_all_landing_content_and_choose_template(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk()
            ->assertSee('Landing Page Builder', false)
            ->assertSee(route('saas.cms.landing'), false);

        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Pilih Template Landing', false)
            ->assertSee('SAAS CORE Mockup', false)
            ->assertSee('Minimal Clean', false)
            ->assertSee('Bold Enterprise', false)
            ->assertSee('name="landing_title"', false)
            ->assertSee('name="landing_checks"', false)
            ->assertSee('name="landing_features"', false)
            ->assertSee('name="landing_products_title"', false)
            ->assertSee('name="enterprise_title"', false);

        // Simpan template minimal + seluruh konten utama dari CMS.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.update'), [
            'landing_template' => 'minimal',
            'landing_badge' => 'Badge Minimal CMS',
            'landing_title' => 'Judul Minimal dari CMS',
            'landing_subtitle' => 'Subjudul minimal dari CMS',
            'landing_cta_primary' => 'Coba Minimal CMS',
            'landing_cta_secondary' => 'Demo Minimal CMS',
            'landing_checks' => "bi-shop|Cek Pertama CMS\nbi-star|Cek Kedua CMS",
            'landing_products_eyebrow' => 'Produk CMS',
            'landing_products_title' => 'Judul Produk CMS',
            'landing_products_subtitle' => 'Subjudul Produk CMS',
            'landing_product_subtitles' => "pos-retail=Retail CMS\npos-resto=Resto CMS",
            'landing_more_title' => 'Produk Ekstra CMS',
            'landing_more_subtitle' => 'Sub Ekstra CMS',
            'landing_arch_badge' => 'Badge Arsitektur CMS',
            'landing_arch_title' => 'Arsitektur CMS',
            'landing_arch_desc' => 'Deskripsi arsitektur CMS',
            'landing_arch_platform' => 'Platform CMS',
            'landing_arch_points' => 'bi-check-lg|Poin Arsitektur CMS',
            'landing_features_badge' => 'Badge Fitur CMS',
            'landing_features_title' => 'Judul Fitur CMS',
            'landing_features' => "bi-star|Fitur Satu CMS\nbi-box|Fitur Dua CMS",
            'landing_features_cta_label' => 'Tombol Fitur CMS',
            'landing_features_cta_url' => '/fitur-cms',
            'landing_trust_title' => 'Trust CMS',
            'landing_trust_desc' => 'Deskripsi trust CMS',
            'landing_industries' => 'bi-shop|Industri CMS',
            'landing_price_teaser_title' => 'Teaser Harga CMS',
            'landing_price_teaser_desc' => 'Deskripsi teaser CMS',
            'landing_price_teaser_cta' => 'CTA Teaser CMS',
            'landing_quote_fallback' => 'Quote fallback CMS',
            'pricing_title' => 'Pricing Title CMS',
            'pricing_subtitle' => 'Pricing Subtitle CMS',
            'landing_plan_levels' => "starter|Starter CMS|Tag Starter CMS\npro|Growth CMS|Tag Growth CMS\nbusiness|Business CMS|Tag Business CMS\nenterprise|Enterprise CMS|Tag Enterprise CMS",
            'enterprise_title' => 'Enterprise CMS',
            'enterprise_description' => 'Deskripsi Enterprise CMS',
            'enterprise_features' => "Fitur Enterprise CMS 1\nFitur Enterprise CMS 2",
            'landing_addons_title' => 'Addon Title CMS',
            'landing_faq_title' => 'FAQ Title CMS',
            'landing_cta_title' => 'CTA Akhir CMS {site_name}',
            'landing_cta_subtitle' => 'Sub CTA Akhir CMS',
            'landing_footer_description' => 'Footer CMS',
            'landing_newsletter_title' => 'Newsletter CMS',
            'landing_newsletter_text' => 'Teks Newsletter CMS',
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');

        $this->assertSame('minimal', SaasCmsSetting::where('key', 'landing_template')->value('value'));
        $this->assertSame('Judul Minimal dari CMS', SaasCmsSetting::where('key', 'landing_title')->value('value'));
        $this->assertTrue(SaasAuditLog::where('action', 'cms.landing_updated')->exists());
        \App\Models\Saas\SaasCmsFaq::create([
            'question' => 'Pertanyaan CMS?', 'answer' => 'Jawaban CMS.', 'active' => true, 'sort_order' => 1,
        ]);
        auth('saas')->logout();

        $this->get('/')->assertOk()
            ->assertSee('data-template="minimal"', false)
            ->assertSee('Judul Minimal dari CMS', false)
            ->assertSee('Subjudul minimal dari CMS', false)
            ->assertSee('Cek Pertama CMS', false)
            ->assertSee('Judul Produk CMS', false)
            ->assertSee('Retail CMS', false)
            ->assertSee('Arsitektur CMS', false)
            ->assertSee('Poin Arsitektur CMS', false)
            ->assertSee('Judul Fitur CMS', false)
            ->assertSee('Fitur Satu CMS', false)
            ->assertSee('Tombol Fitur CMS', false)
            ->assertSee('/fitur-cms', false)
            ->assertSee('Trust CMS', false)
            ->assertSee('Teaser Harga CMS', false)
            ->assertSee('Pricing Title CMS', false)
            ->assertSee('Starter CMS', false)
            ->assertSee('Growth CMS', false)
            ->assertSee('Enterprise CMS', false)
            ->assertSee('Fitur Enterprise CMS 1', false)
            ->assertSee('Addon Title CMS', false)
            ->assertSee('FAQ Title CMS', false)
            ->assertSee('CTA Akhir CMS SAAS CORE', false)
            ->assertSee('Footer CMS', false)
            ->assertSee('Newsletter CMS', false);

        // Ganti ke template bold dan pastikan view/varian berubah.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.update'), [
            'landing_template' => 'bold',
            'landing_title' => 'Judul Bold dari CMS',
            'landing_features' => 'bi-star|Fitur Tiga CMS',
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');
        auth('saas')->logout();

        $this->get('/')->assertOk()
            ->assertSee('data-template="bold"', false)
            ->assertSee('Judul Bold dari CMS', false)
            ->assertSee('Fitur Tiga CMS', false)
            ->assertSee('CTA Akhir CMS SAAS CORE', false);

        // Template tidak dikenal ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.update'), [
            'landing_template' => 'tidak-ada',
            'landing_title' => 'Tidak boleh tersimpan',
        ])->assertSessionHasErrors('landing_template');
        $this->assertSame('bold', SaasCmsSetting::where('key', 'landing_template')->value('value'));
        $this->assertNotSame('Tidak boleh tersimpan', SaasCmsSetting::where('key', 'landing_title')->value('value'));

        // URL tombol fitur berbahaya ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.update'), [
            'landing_template' => 'bold',
            'landing_features_cta_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('landing_features_cta_url');

        // Reset mengembalikan template mockup + teks default.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.reset'))
            ->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');
        $this->assertNull(SaasCmsSetting::where('key', 'landing_template')->first());
        $this->assertTrue(SaasAuditLog::where('action', 'cms.landing_reset')->exists());

        auth('saas')->logout();
        $this->get('/')->assertOk()
            ->assertSee('data-template="mockup"', false)
            ->assertSee('Satu Platform. Enam Solusi.', false)
            ->assertSee('Transaksi Cepat &amp; Aman', false)
            ->assertDontSee('Judul Bold dari CMS', false);
    }

    public function test_landing_builder_requires_cms_permission(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $role = \App\Models\Saas\SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = \App\Models\Saas\SaasUser::create([
            'name' => 'Viewer', 'email' => 'landingviewer@test.local', 'password' => 'password123',
            'saas_role_id' => $role->getKey(), 'active' => true,
        ]);

        $this->get(route('saas.cms.landing'))->assertRedirect('/saas/masuk');
        $this->actingAs($viewer, 'saas')->get(route('saas.cms.landing'))->assertForbidden();
        $this->actingAs($viewer, 'saas')->post(route('saas.cms.landing.update'), ['landing_template' => 'mockup'])->assertForbidden();
    }
}
