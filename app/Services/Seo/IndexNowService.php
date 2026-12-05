<?php

namespace App\Services\Seo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IndexNowService
{
    protected string $key;
    protected string $keyLocation;
    protected array $searchEngines = [
        'https://www.bing.com/indexnow',
        'https://yandex.com/indexnow',
        'https://search.seznam.cz/indexnow',
        'https://indexnow.naver.com/indexnow',
    ];

    public function __construct()
    {
        $this->key = (string) @file_get_contents(public_path('indexnow-key.txt'));
        $tenant = \App\Support\Saas\TenantContext::get();
        $domain = $tenant ? $this->tenantDomain($tenant) : null;
        $host = $domain ?: (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $this->keyLocation = $domain ? 'https://'.$domain.'/indexnow-key.txt' : config('app.url').'/indexnow-key.txt';
        $this->host = $host;
    }

    private ?string $host = null;

    private function tenantDomain(\App\Models\Saas\Tenant $tenant): ?string
    {
        try {
            $domain = $tenant->domains()->where('is_primary', true)->value('domain');
        } catch (\Throwable) {
            $domain = null;
        }

        return $domain ? strtolower((string) $domain) : null;
    }

    public function submit(array $urls): array
    {
        if (empty($urls)) return ['success' => false, 'message' => 'No URLs provided'];

        $payload = [
            'host' => $this->host ?: parse_url((string) config('app.url'), PHP_URL_HOST),
            'key' => $this->key,
            'keyLocation' => $this->keyLocation,
            'urlList' => $urls,
        ];

        $results = [];
        foreach ($this->searchEngines as $engine) {
            try {
                $response = Http::timeout(15)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($engine, $payload);

                $results[$engine] = [
                    'status' => $response->status(),
                    'success' => $response->successful(),
                ];
            } catch (\Throwable $e) {
                $results[$engine] = ['status' => 0, 'error' => $e->getMessage()];
            }
        }

        Log::info('IndexNow: submitted ' . count($urls) . ' URLs', $results);

        return [
            'success' => true,
            'submitted' => count($urls),
            'engines' => $results,
        ];
    }

    public function submitSingle(string $url): array
    {
        return $this->submit([$url]);
    }

    public function submitNewOnly(array $urls): array
    {
        // Cache per-host agar tenant A/B tidak saling menelan dedup.
        $cacheKey = 'indexnow_last_submit_'.preg_replace('/[^a-z0-9.-]/i', '_', (string) ($this->host ?: 'central'));
        $lastSubmit = cache($cacheKey, []);
        $newUrls = array_diff($urls, $lastSubmit);

        if (empty($newUrls)) {
            return ['success' => true, 'submitted' => 0, 'message' => 'No new URLs'];
        }

        $result = $this->submit($newUrls);

        $allSubmitted = array_unique(array_merge($lastSubmit, $newUrls));
        if (count($allSubmitted) > 50000) {
            $allSubmitted = array_slice($allSubmitted, -50000);
        }
        cache([$cacheKey => $allSubmitted], now()->addYear());

        return $result;
    }
}
