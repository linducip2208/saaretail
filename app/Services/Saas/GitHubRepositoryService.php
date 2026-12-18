<?php

namespace App\Services\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductRepositorySync;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Konektor GitHub read-only untuk Product Management & Audit.
 * - Tidak pernah menulis/mengubah repository aplikasi POS.
 * - Token hanya dari config('services.github.token') / env GITHUB_TOKEN, tidak di-log.
 * - Kegagalan (private/404/rate limit/error) dicatat jujur, bukan data palsu.
 */
class GitHubRepositoryService
{
    /** @return array{owner:string,repo:string}|null */
    public function parseRepoUrl(?string $url): ?array
    {
        if (! $url) {
            return null;
        }
        if (! preg_match('~github\.com[/:]([^/]+)/([^/\s?#]+)~i', $url, $m)) {
            return null;
        }

        return ['owner' => $m[1], 'repo' => preg_replace('/\.git$/i', '', $m[2])];
    }

    private function client()
    {
        $http = Http::withHeaders([
            'User-Agent' => 'SaaS-Core-Product-Audit/1.0',
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28',
        ])->timeout((int) config('services.github.timeout', 20));
        $token = trim((string) config('services.github.token', ''));
        if ($token !== '') {
            $http = $http->withToken($token);
        }

        return $http;
    }

    private function apiUrl(string $path): string
    {
        return rtrim((string) config('services.github.api_url', 'https://api.github.com'), '/').'/'.ltrim($path, '/');
    }

    private function getJson(string $path): array
    {
        try {
            $res = $this->client()->get($this->apiUrl($path));
            $status = $res->status();
            $json = $res->json();
            if ($res->successful()) {
                return ['ok' => true, 'status' => $status, 'data' => $json];
            }
            $msg = is_array($json) ? ($json['message'] ?? ('HTTP '.$status)) : ('HTTP '.$status);

            return ['ok' => false, 'status' => $status, 'data' => $json, 'error' => $msg];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => $e->getMessage()];
        }
    }

    private function fetchManifest(array $repo, string $branch, string $path): ?string
    {
        $res = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}/contents/{$path}?ref=".rawurlencode($branch));
        if (! $res['ok'] || ! is_array($res['data'])) {
            return null;
        }
        $data = $res['data'];
        if (($data['type'] ?? null) !== 'file') {
            return null;
        }
        $content = $data['content'] ?? null;
        if (! is_string($content)) {
            return null;
        }

        return base64_decode(str_replace(["\n", "\r", ' '], '', $content)) ?: null;
    }

    /**
     * Inspeksi read-only repository (metadata, commit, release, tree, manifest).
     *
     * @return array<string,mixed>
     */
    public function inspect(Product $product): array
    {
        $repo = $this->parseRepoUrl($product->repository_url);
        if (! $repo) {
            return ['ok' => false, 'status' => 'unavailable', 'http_status' => 0, 'error' => 'URL repository tidak valid atau belum diisi.'];
        }

        $repoRes = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}");
        if (! $repoRes['ok']) {
            $http = (int) $repoRes['status'];
            $status = match (true) {
                $http === 404 => 'not_found',
                $http === 401 => 'unauthorized',
                $http === 403 => 'forbidden_or_rate_limited',
                $http === 429 => 'rate_limited',
                default => 'error',
            };

            return [
                'ok' => false,
                'status' => $status,
                'http_status' => $http,
                'error' => (string) ($repoRes['error'] ?? 'Gagal mengakses repository.'),
                'repo' => $repo,
            ];
        }

        $meta = is_array($repoRes['data']) ? $repoRes['data'] : [];
        $branch = (string) ($meta['default_branch'] ?? 'main');
        $commitRes = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}/commits/".rawurlencode($branch));
        $commit = $commitRes['ok'] && is_array($commitRes['data']) ? $commitRes['data'] : [];
        $releaseRes = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}/releases?per_page=5");
        $releases = $releaseRes['ok'] && is_array($releaseRes['data']) ? $releaseRes['data'] : [];
        $tagsRes = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}/tags?per_page=10");
        $tags = $tagsRes['ok'] && is_array($tagsRes['data']) ? $tagsRes['data'] : [];
        $treeRes = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}/git/trees/".rawurlencode($branch).'?recursive=1');
        $paths = [];
        if ($treeRes['ok'] && is_array($treeRes['data']['tree'] ?? null)) {
            foreach ($treeRes['data']['tree'] as $node) {
                if (($node['type'] ?? null) === 'blob' && isset($node['path'])) {
                    $paths[] = (string) $node['path'];
                }
            }
        }
        $languagesRes = $this->getJson("repos/{$repo['owner']}/{$repo['repo']}/languages");
        $languages = $languagesRes['ok'] && is_array($languagesRes['data']) ? $languagesRes['data'] : [];

        $manifests = [];
        foreach (['composer.json', 'package.json', 'phpunit.xml', 'pubspec.yaml', 'VERSION'] as $file) {
            $content = $this->fetchManifest($repo, $branch, $file);
            if ($content !== null) {
                $manifests[$file] = $content;
            }
        }

        $latestRelease = null;
        if ($releases !== [] && is_array($releases[0] ?? null)) {
            $latestRelease = $releases[0]['tag_name'] ?? $releases[0]['name'] ?? null;
        }
        if (! $latestRelease && $tags !== [] && is_array($tags[0] ?? null)) {
            $latestRelease = $tags[0]['name'] ?? null;
        }

        $summary = $this->summarize($paths, $manifests, $meta, $languages);
        $commitData = [
            'sha' => $commit['sha'] ?? null,
            'message' => isset($commit['commit']['message']) ? trim(explode("\n", (string) $commit['commit']['message'])[0]) : null,
            'at' => $commit['commit']['author']['date'] ?? $commit['commit']['committer']['date'] ?? null,
        ];

        return [
            'ok' => true,
            'status' => 'accessible',
            'repo' => $repo,
            'branch' => $branch,
            'visibility' => ! empty($meta['private']) ? 'private' : 'public',
            'repo_meta' => [
                'full_name' => $meta['full_name'] ?? ($repo['owner'].'/'.$repo['repo']),
                'html_url' => $meta['html_url'] ?? $product->repository_url,
                'description' => $meta['description'] ?? null,
                'language' => $meta['language'] ?? null,
                'default_branch' => $branch,
                'private' => (bool) ($meta['private'] ?? false),
                'pushed_at' => $meta['pushed_at'] ?? null,
                'updated_at' => $meta['updated_at'] ?? null,
                'open_issues_count' => $meta['open_issues_count'] ?? null,
                'license' => $meta['license']['spdx_id'] ?? null,
                'stargazers_count' => $meta['stargazers_count'] ?? 0,
                'forks_count' => $meta['forks_count'] ?? 0,
            ],
            'commit' => $commitData,
            'latest_release' => $latestRelease,
            'releases' => array_map(fn ($r) => [
                'tag_name' => $r['tag_name'] ?? null,
                'name' => $r['name'] ?? null,
                'published_at' => $r['published_at'] ?? null,
            ], array_slice($releases, 0, 5)),
            'tags' => array_map(fn ($t) => $t['name'] ?? null, array_slice($tags, 0, 10)),
            'languages' => $languages,
            'paths' => $paths,
            'manifests' => $manifests,
            'summary' => $summary,
        ];
    }

    /**
     * @param  string[]  $paths
     * @param  array<string,string>  $manifests
     * @param  array<string,mixed>  $meta
     * @param  array<string,int>  $languages
     * @return array<string,mixed>
     */
    private function summarize(array $paths, array $manifests, array $meta, array $languages): array
    {
        $count = fn (callable $fn) => count(array_filter($paths, $fn));
        $match = fn (string $regex) => array_values(array_filter($paths, fn ($p) => (bool) preg_match($regex, $p)));
        $has = fn (string $path) => in_array($path, $paths, true);

        $composer = isset($manifests['composer.json']) ? json_decode($manifests['composer.json'], true) : null;
        $package = isset($manifests['package.json']) ? json_decode($manifests['package.json'], true) : null;
        $require = is_array($composer['require'] ?? null) ? $composer['require'] : [];
        $framework = null;
        if (isset($require['laravel/framework'])) {
            $framework = 'Laravel '.ltrim((string) $require['laravel/framework'], '^~v');
        } elseif (isset($manifests['pubspec.yaml'])) {
            $framework = 'Flutter/Dart';
        } elseif (isset($meta['language'])) {
            $framework = (string) $meta['language'];
        }
        $stack = [];
        if ($framework) {
            $stack[] = $framework;
        }
        foreach (['php' => 'PHP', 'laravel/sanctum' => 'Sanctum', 'barryvdh/laravel-dompdf' => 'DomPDF', 'spatie/laravel-permission' => 'Spatie Permission', 'maatwebsite/excel' => 'Maatwebsite Excel', 'picqer/php-barcode-generator' => 'Barcode'] as $key => $label) {
            if (isset($require[$key])) {
                $stack[] = $key === 'php' ? 'PHP '.$require[$key] : $label;
            }
        }
        $devDeps = is_array($package['devDependencies'] ?? null) ? array_keys($package['devDependencies']) : [];
        $deps = is_array($package['dependencies'] ?? null) ? array_keys($package['dependencies']) : [];
        foreach (['tailwindcss' => 'TailwindCSS', 'vite' => 'Vite', 'playwright' => 'Playwright', 'puppeteer-core' => 'Puppeteer', 'alpinejs' => 'Alpine.js'] as $dep => $label) {
            if (in_array($dep, $devDeps, true) || in_array($dep, $deps, true)) {
                $stack[] = $label;
            }
        }

        $tenantMatches = $match('/TenantDatabaseManager|CentralAuthService|EnsureTenantSession|EnsureCoreTenant|saas-migrations|routes\/core\.php|X-Tenant-Slug/i');
        $outletMatches = $match('/[Oo]utlet|[Bb]ranch/i');
        $browserMatches = $match('/tests\/Browser|\.spec\.(js|ts)|playwright/i');
        $securityMatches = $match('/Security|Sanitizer|Upload|Middleware\/RequirePair|Webhook/i');
        $financeMatches = $match('/CheckoutService|JournalService|Finance|Payment|OrderController|PosController/i');
        $testMatches = $match('/^tests\/.*\.php$/');
        $migrationMatches = $match('/^database\/migrations\/.*\.php$/');
        $controllerMatches = $match('/^app\/Http\/Controllers\/.*\.php$/');
        $apiControllerMatches = $match('/^app\/Http\/Controllers\/Api\/.*\.php$/');
        $serviceMatches = $match('/^app\/Services\/.*\.php$/');
        $docsMatches = $match('/^(docs\/|.*README.*\.md$|.*DEPLOYMENT.*\.md$|CHANGELOG\.md$)/i');
        $flutterMatches = $match('/flutter|pubspec\.yaml/i');

        return [
            'files_count' => count($paths),
            'tests_count' => count($testMatches),
            'migrations_count' => count($migrationMatches),
            'controllers_count' => count($controllerMatches),
            'api_controllers_count' => count($apiControllerMatches),
            'services_count' => count($serviceMatches),
            'browser_qa_files' => count($browserMatches),
            'docs_files' => count($docsMatches),
            'security_files' => count($securityMatches),
            'finance_files' => count($financeMatches),
            'outlet_files' => count($outletMatches),
            'tenant_integration_files' => count($tenantMatches),
            'flutter_files' => count($flutterMatches),
            'has_routes_api' => $has('routes/api.php'),
            'has_artisan' => $has('artisan'),
            'has_phpunit' => $has('phpunit.xml'),
            'has_composer' => isset($manifests['composer.json']),
            'has_package_json' => isset($manifests['package.json']),
            'has_env_example' => $has('.env.example'),
            'has_env_production_example' => $has('.env.production.example'),
            'has_deploy_doc' => $has('DEPLOYMENT.md') || $has('docs/DEPLOYMENT.md'),
            'has_ci' => count($match('/^\.github\/workflows\//')) > 0,
            'has_readme' => count($match('/^README\.md$/i')) > 0,
            'has_license_pair' => count($match('/PairController|RequirePair|LicenseClient/i')) > 0,
            'has_saas_core_integration' => count($tenantMatches) > 0,
            'has_tenant_db_manager' => count($match('/TenantDatabaseManager|TenantContext/i')) > 0,
            'has_multi_outlet' => count($outletMatches) > 0,
            'tenant_matches' => array_slice($tenantMatches, 0, 8),
            'outlet_matches' => array_slice($outletMatches, 0, 8),
            'browser_matches' => array_slice($browserMatches, 0, 8),
            'framework' => $framework,
            'tech_stack' => array_values(array_unique($stack)),
            'languages' => $languages,
            'composer_name' => $composer['name'] ?? null,
            'composer_description' => $composer['description'] ?? null,
            'php_require' => $require['php'] ?? null,
            'laravel_require' => $require['laravel/framework'] ?? null,
            'has_sanctum' => isset($require['laravel/sanctum']),
            'has_spatie_permission' => isset($require['spatie/laravel-permission']),
            'test_manifest' => isset($manifests['phpunit.xml']),
            'version_file' => isset($manifests['VERSION']) ? trim($manifests['VERSION']) : null,
        ];
    }

    /** @param array<string,mixed> $inspect */
    public function persistSync(Product $product, array $inspect, ?int $actorId = null): ProductRepositorySync
    {
        $ok = (bool) ($inspect['ok'] ?? false);
        if ($ok) {
            $summary = $inspect['summary'] ?? [];
            $commit = $inspect['commit'] ?? [];
            $repoMeta = $inspect['repo_meta'] ?? [];
            $product->fill([
                'repository_visibility' => $inspect['visibility'] ?? 'public',
                'repository_status' => 'accessible',
                'repository_default_branch' => $inspect['branch'] ?? null,
                'repository_last_commit_sha' => $commit['sha'] ?? null,
                'repository_last_commit_message' => isset($commit['message']) ? mb_substr((string) $commit['message'], 0, 500) : null,
                'repository_last_commit_at' => ! empty($commit['at']) ? \Illuminate\Support\Carbon::parse($commit['at']) : null,
                'repository_latest_release' => $inspect['latest_release'] ?? null,
                'repository_last_synced_at' => now(),
                'repository_last_error' => null,
                'repository_meta' => array_merge($repoMeta, [
                    'summary' => $summary,
                    'releases' => $inspect['releases'] ?? [],
                    'tags' => $inspect['tags'] ?? [],
                    'synced_at' => now()->toIso8601String(),
                ]),
                'framework' => $summary['framework'] ?? $product->framework,
                'tech_stack' => ! empty($summary['tech_stack']) ? implode(', ', $summary['tech_stack']) : $product->tech_stack,
            ]);
            if (empty($product->version) && ! empty($inspect['latest_release'])) {
                $product->version = $inspect['latest_release'];
            }
            $product->save();
        } else {
            $product->fill([
                'repository_status' => $inspect['status'] ?? 'error',
                'repository_last_synced_at' => now(),
                'repository_last_error' => mb_substr((string) ($inspect['error'] ?? 'Gagal sinkronisasi repository.'), 0, 1000),
            ]);
            $product->save();
        }

        return ProductRepositorySync::create([
            'product_id' => $product->getKey(),
            'synced_by_saas_user_id' => $actorId,
            'status' => $inspect['status'] ?? ($ok ? 'accessible' : 'error'),
            'default_branch' => $inspect['branch'] ?? null,
            'commit_sha' => $inspect['commit']['sha'] ?? null,
            'commit_message' => isset($inspect['commit']['message']) ? mb_substr((string) $inspect['commit']['message'], 0, 500) : null,
            'commit_at' => ! empty($inspect['commit']['at']) ? \Illuminate\Support\Carbon::parse($inspect['commit']['at']) : null,
            'latest_release' => $inspect['latest_release'] ?? null,
            'error' => $ok ? null : mb_substr((string) ($inspect['error'] ?? 'Gagal sinkronisasi.'), 0, 1000),
            'meta' => $ok ? ($inspect['summary'] ?? []) : ['http_status' => $inspect['http_status'] ?? null],
        ]);
    }

    /** @return array<string,mixed> */
    public function sync(Product $product, ?int $actorId = null): array
    {
        $inspect = $this->inspect($product);
        $this->persistSync($product, $inspect, $actorId);
        if (! ($inspect['ok'] ?? false)) {
            Log::warning('GitHub repo sync gagal', ['product' => $product->slug, 'status' => $inspect['status'] ?? 'error']);
        }

        return $inspect;
    }

    /** @return array{synced:int,accessible:int,failed:int} */
    public function syncAll(?string $slug = null, ?int $actorId = null): array
    {
        $query = Product::whereNotNull('repository_url')->where('repository_url', '!=', '');
        if ($slug) {
            $query->where('slug', $slug);
        }
        $stats = ['synced' => 0, 'accessible' => 0, 'failed' => 0];
        foreach ($query->get() as $product) {
            $res = $this->sync($product, $actorId);
            $stats['synced']++;
            if ($res['ok'] ?? false) {
                $stats['accessible']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }
}
