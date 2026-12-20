<?php

namespace Tests\Feature;

use App\Services\Docs\DocsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocsPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_docs_index_renders_portal_search_and_demo_accounts_only_in_demo_mode(): void
    {
        config(['pos.demo_mode' => true]);

        $this->get('/docs')->assertOk()
            ->assertSee('Dokumentasi Resmi')
            ->assertSee('Jelajahi semua dokumentasi')
            ->assertSee('Ringkasan Dokumentasi')
            ->assertSee('name="q"', false)
            ->assertSee('owner@pos-retail.test');

        $this->get('/docs?q=payment+gateway')->assertOk()
            ->assertSee('Hasil untuk')
            ->assertSee('Billing &amp; Payment Gateway', false);

        $this->app['env'] = 'production';
        config(['pos.demo_mode' => false]);

        $this->get('/docs')->assertOk()->assertDontSee('owner@pos-retail.test');
    }

    public function test_docs_catalog_sections_articles_and_screenshot_files_are_complete(): void
    {
        $service = app(DocsService::class);
        $sections = $service->sections();
        $articles = $service->articles();

        $this->assertCount(8, $sections);
        $this->assertGreaterThanOrEqual(25, count($articles));

        foreach (array_keys($sections) as $sectionKey) {
            $this->assertNotEmpty($service->articlesBySection($sectionKey), "Section {$sectionKey} harus punya artikel.");
        }

        $this->assertNotEmpty($service->articlesBySection('saas-admin'));
        $this->assertGreaterThanOrEqual(40, $service->screenshotCount());

        foreach ($articles as $article) {
            $label = $article['section'].'/'.$article['slug'];
            $this->assertNotSame('', trim($article['title']), "Judul kosong: {$label}");
            $this->assertStringContainsString('<', $article['html'], "Konten HTML kosong: {$label}");

            preg_match_all('/<img[^>]+src="([^"]+)"/', $article['html'], $matches);
            foreach ($matches[1] as $src) {
                $path = parse_url($src, PHP_URL_PATH);
                $this->assertFileExists(public_path(ltrim((string) $path, '/')), "Gambar tidak ditemukan ({$src}) di {$label}");
            }

            preg_match_all('/<img\b[^>]*>/', $article['html'], $imgTags);
            foreach ($imgTags[0] as $imgTag) {
                $this->assertStringContainsString('width="', $imgTag, "Gambar tanpa width di {$label}");
                $this->assertStringContainsString('height="', $imgTag, "Gambar tanpa height di {$label}");
            }
        }
    }

    public function test_docs_section_and_article_pages_render_with_toc_and_real_screenshots(): void
    {
        $this->get('/docs/saas-admin')->assertOk()
            ->assertSee('Panel SaaS (/saas)')
            ->assertSee(route('docs.show', ['saas-admin', 'masuk-dashboard']), false);

        $this->get('/docs/saas-admin/masuk-dashboard')->assertOk()
            ->assertSee('Login &amp; Dashboard Admin /saas', false)
            ->assertSee('Di halaman ini', false)
            ->assertSee('/docs/screenshots/saas-dashboard.jpg', false)
            ->assertSee('/docs/screenshots/saas-mobile.jpg', false)
            ->assertSee('rel="canonical"', false);

        $this->get('/docs/saas-admin/tidak-ada')->assertNotFound();
        $this->get('/docs/kategori-tidak-ada')->assertNotFound();
        $this->get('/docs/kategori-tidak-ada/artikel')->assertNotFound();
    }
}
