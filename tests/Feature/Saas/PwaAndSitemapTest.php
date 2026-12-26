<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasCmsPost;
use App\Models\Saas\SaasCmsSetting;
use Illuminate\Support\Facades\Cache;

class PwaAndSitemapTest extends SaasTestCase
{
    public function test_dynamic_pwa_manifest_follows_cms_branding_and_landing_registers_sw(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        $this->get('/manifest.webmanifest')->assertOk()
            ->assertHeader('content-type', 'application/manifest+json; charset=utf-8')
            ->assertJsonPath('name', 'SAAS CORE')
            ->assertJsonPath('start_url', '/')
            ->assertJsonPath('scope', '/')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('theme_color', '#1668e8');
        $json = $this->get('/manifest.webmanifest')->json();
        $this->assertNotEmpty($json['icons']);
        $this->assertContains('/produk', array_column($json['shortcuts'], 'url'));

        // Ganti branding di CMS -> manifest ikut berubah.
        SaasCmsSetting::updateOrCreate(['key' => 'site_name'], ['value' => 'SAAS CORE Nusantara']);
        SaasCmsSetting::updateOrCreate(['key' => 'landing_meta_description'], ['value' => 'Deskripsi PWA dari CMS']);
        $this->get('/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'SAAS CORE Nusantara')
            ->assertJsonPath('short_name', 'SAAS CORE Nusantara')
            ->assertJsonPath('description', 'Deskripsi PWA dari CMS');

        // Landing mockup memuat manifest, ikon Apple, theme-color, dan registrasi service worker.
        $this->get('/')->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js')", false);

        // Template minimal & bold juga memuat PWA.
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'bold']);
        $this->get('/')->assertOk()->assertSee('data-template="bold"', false)
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js')", false);

        $sw = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("pos-retail-v9", $sw);
        $this->assertStringContainsString('/manifest.webmanifest', $sw);
    }

    public function test_sitemap_includes_saas_web_routes_and_published_cms_posts_only(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        Cache::flush();

        $static = $this->get('/sitemap-static.xml')->assertOk()->getContent();
        foreach (['/produk', '/harga', '/bandingkan-paket', '/fitur', '/solusi', '/tentang', '/kontak', '/wawasan'] as $path) {
            $this->assertStringContainsString('<loc>http://pos-retail.test'.$path.'</loc>', $static, 'Sitemap static harus memuat '.$path);
        }

        SaasCmsPost::create([
            'slug' => 'artikel-pwa-cms', 'title' => 'Artikel PWA CMS', 'content' => '<p>Isi</p>',
            'status' => 'published', 'published_at' => now()->subHour(),
        ]);
        SaasCmsPost::create([
            'slug' => 'artikel-draft-cms', 'title' => 'Draft CMS', 'content' => '<p>Draft</p>', 'status' => 'draft',
        ]);
        Cache::flush();
        $cms = $this->get('/sitemap-cms.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>http://pos-retail.test/wawasan/artikel-pwa-cms</loc>', $cms);
        $this->assertStringNotContainsString('artikel-draft-cms', $cms);
    }
}
