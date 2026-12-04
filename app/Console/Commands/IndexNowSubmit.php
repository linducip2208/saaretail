<?php

namespace App\Console\Commands;

use App\Services\Seo\IndexNowService;
use App\Services\PseoService;
use App\Models\BlogPost;
use Illuminate\Console\Command;

class IndexNowSubmit extends Command
{
    protected $signature = 'seo:indexnow
                            {--url= : Submit a single URL}
                            {--new : Submit only new URLs since last run}';

    protected $description = 'Submit URLs to IndexNow (Bing, Yandex, Seznam, Naver)';

    public function handle(IndexNowService $service): int
    {
        if ($this->option('url')) {
            $result = $service->submitSingle($this->option('url'));
            $this->info("Submitted 1 URL. Success: " . ($result['success'] ? 'yes' : 'no'));
            return 0;
        }

        $tenant = \App\Support\Saas\TenantContext::get();

        if ($this->option('new')) {
            $this->info('Scanning URLs for new IndexNow submission...');
            if ($tenant) {
                $urls = $this->tenantUrls($tenant);
            } else {
                $pages = app(PseoService::class)->getAllPages();
                $urls = array_map(fn (array $page) => url($page['url']), $pages);
                $urls = array_merge($urls, BlogPost::published()->pluck('slug')->map(fn ($slug) => url('/blog/'.$slug))->all());
            }
            $this->info('Using generated sitemap pages...');
            $result = $service->submitNewOnly($urls);
            $this->info("New URLs submitted: {$result['submitted']}");
            return 0;
        }

        $this->info('Submitting default URLs to IndexNow...');
        $urls = $tenant ? $this->tenantUrls($tenant) : [
            config('app.url') . '/',
            config('app.url') . '/docs',
            config('app.url') . '/blog',
            config('app.url') . '/faq',
            config('app.url') . '/contact',
        ];
        $result = $service->submit($urls);

        if ($result['success']) {
            $this->info("Successfully submitted {$result['submitted']} URLs.");
        } else {
            $this->error('Submission failed.');
        }

        return 0;
    }

    /**
     * URL publik milik tenant (domain primer + konten CMS tenant yang
     * published). Dipakai saat command jalan dalam konteks tenant
     * (mis. via saas:for-each-tenant).
     *
     * @return list<string>
     */
    public function tenantUrls(\App\Models\Saas\Tenant $tenant): array
    {
        // Domain dibaca di CENTRAL sebelum switch (model central mengikuti
        // koneksi default saat testing).
        $domain = $tenant->domains()->where('is_primary', true)->value('domain')
            ?: $tenant->slug.'.'.config('saas.central_domain');
        $base = 'https://'.strtolower((string) $domain);
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant);
        try {
            $urls = [$base.'/', $base.'/blog', $base.'/faq', $base.'/contact'];
            foreach (\App\Models\CmsPage::published()->pluck('slug') as $slug) {
                $urls[] = $base.'/halaman/'.$slug;
            }
            foreach (\App\Models\CmsArticle::published()->pluck('slug') as $slug) {
                $urls[] = $base.'/artikel/'.$slug;
            }
            return array_values(array_unique($urls));
        } finally {
            $db->restoreCentral();
        }
    }
}
