<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasCmsSetting;
use Illuminate\Http\Response;

/**
 * Manifest PWA publik SAAS CORE yang mengikuti branding CMS.
 * Manifest aplikasi POS tenant tetap di /manifest.json.
 */
class PwaController extends Controller
{
    public function manifest(): Response
    {
        $settings = [];
        try {
            $settings = SaasCmsSetting::pluck('value', 'key')->all();
        } catch (\Throwable) {
            // Instalasi tanpa migrasi SaaS memakai default SAAS CORE.
        }

        $name = trim((string) ($settings['site_name'] ?? '')) ?: 'SAAS CORE';
        $tagline = trim((string) ($settings['tagline'] ?? '')) ?: 'One Platform. Six Solutions.';

        $manifest = [
            'id' => '/',
            'name' => $name,
            'short_name' => $name,
            'description' => trim((string) ($settings['landing_meta_description'] ?? '')) ?: $tagline,
            'scope' => '/',
            'start_url' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#ffffff',
            'theme_color' => '#1668e8',
            'lang' => 'id',
            'icons' => [
                ['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => asset('pwa/icon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
            ],
            'shortcuts' => [
                ['name' => 'Katalog Produk', 'url' => '/produk'],
                ['name' => 'Harga & Paket', 'url' => '/harga'],
                ['name' => 'Wawasan', 'url' => '/wawasan'],
                ['name' => 'Kontak', 'url' => '/kontak'],
            ],
        ];

        return response(
            json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            200
        )->header('Content-Type', 'application/manifest+json; charset=utf-8');
    }
}
