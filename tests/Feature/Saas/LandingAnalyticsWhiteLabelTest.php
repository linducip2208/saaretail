<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Reseller;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasLandingEvent;
use App\Models\Saas\SaasLead;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantBrandingProfile;

class LandingAnalyticsWhiteLabelTest extends SaasTestCase
{
    public function test_landing_tracks_pageview_attribution_lead_conversion_and_admin_analytics(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        // Template publik memuat script atribusi + form ter-track.
        $this->get('/?utm_source=facebook&utm_medium=social&utm_campaign=launch')
            ->assertOk()
            ->assertSee('saas_attr_v1', false)
            ->assertSee('utm_source', false)
            ->assertSee('data-track="newsletter"', false);
        $this->get('/kontak')->assertOk()->assertSee('data-track="contact"', false);

        $first = SaasLandingEvent::where('event', 'page_view')->where('path', '/')->firstOrFail();
        $this->assertSame('facebook', $first->utm_source);
        $this->assertSame('social', $first->utm_medium);
        $this->assertSame('launch', $first->utm_campaign);
        $this->assertNotEmpty($first->visitor_id);

        $this->get('/harga/pos-retail?utm_source=google&utm_medium=cpc&utm_campaign=retail_q4&utm_term=pos')
            ->assertOk();
        $pricingEvent = SaasLandingEvent::where('event', 'page_view')->where('path', '/harga/pos-retail')->firstOrFail();
        $this->assertSame('google', $pricingEvent->utm_source);
        $this->assertSame('retail_q4', $pricingEvent->utm_campaign);
        $this->assertSame('pos', $pricingEvent->utm_term);

        // Form kontak menyimpan atribusi lengkap ke lead + event konversi.
        $this->post('/kontak', [
            'name' => 'Rina Atribusi', 'email' => 'rina.attr@contoh.id', 'company' => 'PT Atribusi',
            'message' => 'Minta demo', 'product_slug' => 'pos-retail',
            'utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'retail_q4',
            'utm_term' => 'pos', 'utm_content' => 'iklan-a', 'referrer' => 'https://google.com/search?q=pos',
            'landing_page' => '/harga/pos-retail', 'visitor_id' => 'visitor-test-001',
        ])->assertRedirect(route('saas.page', ['slug' => 'kontak']))->assertSessionHas('success');

        $lead = SaasLead::where('email', 'rina.attr@contoh.id')->firstOrFail();
        $this->assertSame('google', $lead->utm_source);
        $this->assertSame('cpc', $lead->utm_medium);
        $this->assertSame('retail_q4', $lead->utm_campaign);
        $this->assertSame('pos', $lead->utm_term);
        $this->assertSame('iklan-a', $lead->utm_content);
        $this->assertSame('https://google.com/search?q=pos', $lead->referrer);
        $this->assertSame('/harga/pos-retail', $lead->landing_page);
        $this->assertSame('visitor-test-001', $lead->visitor_id);

        $leadEvent = SaasLandingEvent::where('event', 'lead_submit')->where('lead_id', $lead->getKey())->firstOrFail();
        $this->assertSame('google', $leadEvent->utm_source);
        $this->assertSame('contact', $leadEvent->meta);

        // Newsletter: lead baru + event, email duplikat tidak menambah lead/event.
        $this->post('/newsletter', [
            'email' => 'NEWS@contoh.id', 'utm_source' => 'linkedin', 'utm_campaign' => 'b2b',
            'visitor_id' => 'visitor-test-002',
        ])->assertRedirect(route('home').'#newsletter');
        $news = SaasLead::where('email', 'news@contoh.id')->firstOrFail();
        $this->assertSame('linkedin', $news->utm_source);
        $this->assertSame('visitor-test-002', $news->visitor_id);
        $before = SaasLandingEvent::where('event', 'lead_submit')->count();
        $this->post('/newsletter', ['email' => 'news@contoh.id', 'visitor_id' => 'visitor-test-003']);
        $this->assertSame($before, SaasLandingEvent::where('event', 'lead_submit')->count());

        // Honeypot tidak menyimpan lead/event.
        $leadsBefore = SaasLead::count();
        $this->post('/kontak', [
            'name' => 'Bot', 'email' => 'bot@contoh.id', 'message' => 'spam',
            'website' => 'http://spam.example', 'utm_source' => 'spam',
        ])->assertSessionHas('success');
        $this->assertSame($leadsBefore, SaasLead::count());

        // Admin analytics & export CSV memuat atribusi.
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get(route('saas.cms.landing.analytics', ['days' => 30]))
            ->assertOk()
            ->assertSee('Analitik Landing', false)
            ->assertSee('facebook', false)
            ->assertSee('retail_q4', false)
            ->assertSee('rina.attr@contoh.id', false)
            ->assertSee('/harga/pos-retail', false);
        $this->actingAs($super, 'saas')->get(route('saas.cms'))
            ->assertOk()
            ->assertSee('retail_q4', false)
            ->assertSee('rina.attr@contoh.id', false);

        $export = $this->actingAs($super, 'saas')->get(route('saas.cms.leads.export'))->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('utm_source', $csv);
        $this->assertStringContainsString('retail_q4', $csv);

        // Viewer tanpa permission cms.manage ditolak.
        $viewerRole = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'analytics.viewer@test.local', 'password' => 'password123',
            'saas_role_id' => $viewerRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->get(route('saas.cms.landing.analytics'))->assertForbidden();
    }

    public function test_white_label_custom_domain_branding_applies_to_landing_templates_and_manifest(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        Reseller::create([
            'name' => 'PT Maju Teknologi', 'code' => 'MAJU', 'commission_percent' => 10,
            'brand_name' => 'MajuPOS', 'brand_tagline' => 'POS untuk UMKM',
            'brand_description' => 'Solusi POS lengkap dari MajuPOS',
            'logo_url' => 'https://maju.id/logo.png', 'favicon_url' => 'https://maju.id/favicon.ico',
            'primary_color' => '#0ea5e9', 'secondary_color' => '#111827', 'accent_color' => '#f59e0b',
            'support_email' => 'support@maju.id', 'custom_domain' => 'pos.maju.id',
            'custom_domain_verified_at' => now(), 'white_label_enabled' => true,
            'hide_platform_branding' => true, 'active' => true,
        ]);

        // Domain terverifikasi: landing memakai brand reseller, bukan brand pusat.
        $this->get('http://pos.maju.id/')->assertOk()
            ->assertSee('MajuPOS', false)
            ->assertSee('https://maju.id/logo.png', false)
            ->assertSee('https://maju.id/favicon.ico', false)
            ->assertSee('--blue:#0ea5e9', false)
            ->assertSee('name="theme-color" content="#0ea5e9"', false)
            ->assertSee('support@maju.id', false)
            ->assertDontSee('<title>SAAS CORE', false);

        // Semua template memakai override brand yang sama.
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'bold']);
        $this->get('http://pos.maju.id/')->assertOk()
            ->assertSee('data-template="bold"', false)
            ->assertSee('MajuPOS', false)
            ->assertSee('https://maju.id/logo.png', false)
            ->assertSee('--blue:#0ea5e9', false)
            ->assertDontSee('<title>SAAS CORE', false);
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'minimal']);
        $this->get('http://pos.maju.id/')->assertOk()
            ->assertSee('data-template="minimal"', false)
            ->assertSee('MajuPOS', false)
            ->assertSee('--blue:#0ea5e9', false);
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'mockup']);

        // Manifest PWA dinamis mengikuti domain & branding reseller.
        $this->get('http://pos.maju.id/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'MajuPOS')
            ->assertJsonPath('short_name', 'MajuPOS')
            ->assertJsonPath('description', 'Solusi POS lengkap dari MajuPOS')
            ->assertJsonPath('theme_color', '#0ea5e9')
            ->assertJsonPath('white_label_source', 'reseller');
        $icons = $this->get('http://pos.maju.id/manifest.webmanifest')->json('icons');
        $this->assertContains('https://maju.id/logo.png', array_column($icons, 'src'));

        // Domain belum/tidak terverifikasi tetap memakai brand pusat.
        Reseller::create([
            'name' => 'PT Belum Verifikasi', 'code' => 'BELUM', 'commission_percent' => 10,
            'brand_name' => 'BelumPOS', 'primary_color' => '#dc2626', 'custom_domain' => 'belum.id',
            'white_label_enabled' => true, 'active' => true,
        ]);
        $this->get('http://belum.id/')->assertOk()
            ->assertSee('SAAS CORE', false)
            ->assertDontSee('BelumPOS', false);
        $this->get('http://belum.id/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'SAAS CORE')
            ->assertJsonMissingPath('white_label_source');
        $this->get('http://pos-retail.test/')->assertOk()
            ->assertSee('SAAS CORE', false)
            ->assertDontSee('MajuPOS', false);
    }

    public function test_tenant_branding_verified_custom_domain_overrides_public_landing(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $tenant = $this->makeTenant('toko_runtime_wl');
        TenantBrandingProfile::create([
            'tenant_id' => $tenant->getKey(), 'display_name' => 'Toko Runtime WL',
            'logo_url' => 'https://cdn.runtime.id/logo.png', 'favicon_url' => 'https://cdn.runtime.id/fav.ico',
            'primary_color' => '#dc2626', 'secondary_color' => '#0f172a', 'accent_color' => '#f59e0b',
            'custom_domain' => 'toko.runtime.id', 'domain_verified_at' => now(), 'active' => true,
        ]);

        $this->get('http://toko.runtime.id/')->assertOk()
            ->assertSee('Toko Runtime WL', false)
            ->assertSee('https://cdn.runtime.id/logo.png', false)
            ->assertSee('--blue:#dc2626', false)
            ->assertDontSee('<title>SAAS CORE', false);
        $this->get('http://toko.runtime.id/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'Toko Runtime WL')
            ->assertJsonPath('theme_color', '#dc2626')
            ->assertJsonPath('white_label_source', 'tenant');
    }
}
