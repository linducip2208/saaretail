<?php

namespace App\Http\Middleware;

use App\Services\LicenseClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block ALL routes (admin, user, storefront, anything) until the app is paired
 * to a license. Only `/__pair*` and a small dev-allowlist are accessible
 * without a valid .license.lock for the current host.
 */
class RequirePair
{
    use \App\Http\Middleware\Concerns\ChecksLicenseBypass;

    public function __construct(private LicenseClient $client) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Request bertenant memakai langganan SaaS, bukan file lock lisensi.
        if (\App\Support\Saas\TenantContext::get() || $request->attributes->get('tenant')) {
            return $next($request);
        }

        if ($this->shouldBypass($request)) {
            return $next($request);
        }

        $path = '/' . ltrim($request->path(), '/');
        $domain = strtolower($request->getHost());
        $data   = $this->client->verify($domain);

        if ($data) {
            $request->attributes->set('license', $data);
            return $next($request);
        }

        // API: JSON 403 (kontrak Flutter), bukan redirect HTML.
        if (str_starts_with($path, '/api/')) {
            return response()->json([
                'message' => 'Instalasi ini belum terpasang lisensi. Buka /__pair di browser untuk aktivasi.',
                'code'    => 'LICENSE_REQUIRED',
            ], 403);
        }

        // Not paired (or invalid/tampered) — redirect to wizard
        return redirect()->to('/__pair');
    }

    private function shouldBypass(Request $request): bool
    {
        $path = '/' . ltrim($request->path(), '/');

        // Always allow the wizard itself
        if (str_starts_with($path, '/__pair')) return true;

        // Health check / debug
        if ($path === '/up') return true;
        if (str_starts_with($path, '/_debugbar')) return true;

        // Public marketing & docs (accessible without license)
        if ($path === '/' || $path === '') return true;
        if ($path === '/docs' || str_starts_with($path, '/docs/')) return true;

        // Website publik SAAS CORE (landing/CMS/pricing/PWA) tetap dapat diakses
        // dari domain kustom white-label tanpa terikat host lisensi panel.
        $publicSaas = ['/produk', '/harga', '/bandingkan-paket', '/fitur', '/solusi', '/tentang', '/kontak', '/wawasan', '/manifest.webmanifest', '/newsletter'];
        foreach ($publicSaas as $publicPath) {
            if ($path === $publicPath || str_starts_with($path, $publicPath.'/')) return true;
        }
        if ($path === '/sitemap.xml' || str_starts_with($path, '/sitemap-')) return true;
        if ($path === '/sitemap') return true;
        if ($path === '/llms.txt' || $path === '/llms-full.txt') return true;
        if ($path === '/robots.txt') return true;
        if (str_starts_with($path, '/marketing/')) return true;

        // Blog (public content, SEO)
        if (str_starts_with($path, '/blog')) return true;

        // FAQ, Contact & Legal (public)
        if ($path === '/faq' || $path === '/contact' || $path === '/privacy' || $path === '/terms') return true;

        // PSEO routes (public marketing pages)
        $pseoPrefixes = [
            '/beli-', '/jual-', '/harga-', '/source-code-',
            '/bandingkan/', '/compare/', '/alternatif-', '/alternatives-to-',
            '/best-', '/aplikasi-pos-', '/aplikasi-kasir-', '/aplikasi-toko-',
            '/software-kasir-', '/sistem-kasir-', '/program-kasir-',
            '/point-of-sale-', '/pos-system-', '/daftar-', '/rekomendasi-',
            '/tips-', '/cara-', '/review-', '/pos-',
        ];
        foreach ($pseoPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) return true;
        }

        // Portal customer area (accessible without license)
        if (str_starts_with($path, '/portal')) return true;

        // API & webhooks: webhook pembayaran/marketplace wajib lolos agar
        // callback tidak menggantung; endpoint API lain dijaga di handle()
        // (respons JSON 403) karena middleware ini juga berjalan global.
        if (str_starts_with($path, '/api/v1/webhooks')) return true;

        // Localhost dev bypass
        return $this->devBypass($request);
    }
}
