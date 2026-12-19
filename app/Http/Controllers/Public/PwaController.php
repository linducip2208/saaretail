<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasCmsSetting;
use App\Services\Saas\WhiteLabelService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Manifest PWA publik SAAS CORE yang mengikuti branding CMS dan custom domain
 * white-label (reseller/tenant terverifikasi).
 * Manifest aplikasi POS tenant tetap di /manifest.json.
 */
class PwaController extends Controller
{
    public function manifest(Request $request, WhiteLabelService $whiteLabel): Response
    {
        $settings = [];
        try {
            $settings = SaasCmsSetting::pluck('value', 'key')->all();
        } catch (\Throwable) {
            // Instalasi tanpa migrasi SaaS memakai default SAAS CORE.
        }

        $brand = null;
        try {
            $brand = $whiteLabel->brandForDomain($request->getHost());
        } catch (\Throwable) {
            $brand = null;
        }

        $name = trim((string) ($brand['brand_name'] ?? '')) ?: (trim((string) ($settings['site_name'] ?? '')) ?: 'SAAS CORE');
        $tagline = trim((string) ($brand['tagline'] ?? '')) ?: (trim((string) ($settings['tagline'] ?? '')) ?: 'One Platform. Six Solutions.');
        $description = trim((string) ($brand['description'] ?? ''))
            ?: (trim((string) ($settings['landing_meta_description'] ?? '')) ?: $tagline);
        $themeColor = $this->safeHex($brand['primary_color'] ?? null, '#1668e8');
        $background = '#ffffff';

        $icons = [
            ['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('pwa/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('pwa/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ['src' => asset('pwa/icon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
        ];
        if (! empty($brand['logo_url']) && is_string($brand['logo_url'])
            && (str_starts_with($brand['logo_url'], 'https://') || str_starts_with($brand['logo_url'], 'http://'))) {
            $icons[] = ['src' => $brand['logo_url'], 'sizes' => 'any', 'type' => 'image/png', 'purpose' => 'any'];
        }

        $manifest = [
            'id' => '/',
            'name' => $name,
            'short_name' => $name,
            'description' => \Illuminate\Support\Str::limit($description, 500, ''),
            'scope' => '/',
            'start_url' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => $background,
            'theme_color' => $themeColor,
            'lang' => 'id',
            'icons' => $icons,
            'shortcuts' => [
                ['name' => 'Katalog Produk', 'url' => '/produk'],
                ['name' => 'Harga & Paket', 'url' => '/harga'],
                ['name' => 'Wawasan', 'url' => '/wawasan'],
                ['name' => 'Kontak', 'url' => '/kontak'],
            ],
        ];
        if (is_array($brand) && ! empty($brand['source'])) {
            $manifest['white_label_source'] = (string) $brand['source'];
        }

        return response(
            json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            200
        )->header('Content-Type', 'application/manifest+json; charset=utf-8');
    }

    private function safeHex(mixed $value, string $fallback): string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
    }
}
