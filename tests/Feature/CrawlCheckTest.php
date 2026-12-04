<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrawlCheckTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\DataProvider('publicUrls')]
    public function test_url_publik_tidak_500(string $url, int $min = 200, int $max = 399): void
    {
        $response = $this->get($url);
        $this->assertGreaterThanOrEqual($min, $response->status(), "$url status {$response->status()}");
        $this->assertLessThanOrEqual($max, $response->status(), "$url status {$response->status()}");
    }

    public static function publicUrls(): array
    {
        return [
            'home' => ['/'],
            'privacy' => ['/privacy'],
            'terms' => ['/terms'],
            'faq' => ['/faq'],
            'contact' => ['/contact'],
            'blog' => ['/blog'],
            'blog feed' => ['/blog/feed.xml'],
            'docs' => ['/docs'],
            'docs api' => ['/docs/api'],
            'sitemap index' => ['/sitemap.xml'],
            'sitemap static' => ['/sitemap-static.xml'],
            'sitemap blog' => ['/sitemap-blog.xml'],
            'sitemap cms' => ['/sitemap-cms.xml'],
            'robots' => ['/robots.txt'],
            'llms' => ['/llms.txt'],
            'sitemap html' => ['/sitemap'],
            'brand api' => ['/api/v1/brand'],
            'up' => ['/up'],
            'pair wizard' => ['/__pair'],
            'pos guest' => ['/pos'],
            'admin login' => ['/admin/login'],
        ];
    }

    public function test_aset_statis_ada_di_disk(): void
    {
        foreach (['manifest.json', 'sw.js', 'favicon.ico', 'brand/logo-posretail.png', 'assets/posretail/01-logo-posretail.png', 'pwa/icon-192.png', 'pwa/icon-512.png', 'pwa/maskable-512.png'] as $file) {
            $this->assertFileExists(public_path($file), "public/$file harus ada.");
        }
    }

    public function test_cms_404_valid(): void
    {
        $this->get('/halaman/tidak-ada-xyz')->assertNotFound();
        $this->get('/artikel/tidak-ada-xyz')->assertNotFound();
    }
}
