<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasCmsSetting;

/**
 * Governansi aset landing (custom CSS & scripts) dengan permission terpisah `cms.assets`.
 * CSS dibersihkan dari konstruksi berbahaya; script hanya dirender bila diaktifkan eksplisit.
 */
class LandingAssetService
{
    public const KEYS = ['landing_custom_css', 'landing_custom_js', 'landing_custom_js_enabled'];

    /**
     * @param  array<string,string>|null  $stored
     * @return array{css:string,js:string,js_enabled:bool}
     */
    public function resolve(?array $stored = null): array
    {
        $stored ??= SaasCmsSetting::pluck('value', 'key')->all();
        $enabled = trim((string) ($stored['landing_custom_js_enabled'] ?? '')) === '1';

        return [
            'css' => $this->sanitizeCss((string) ($stored['landing_custom_css'] ?? '')),
            'js' => $this->sanitizeJs((string) ($stored['landing_custom_js'] ?? '')),
            'js_enabled' => $enabled,
        ];
    }

    /**
     * Simpan aset landing. Nilai kosong menghapus override.
     *
     * @param  array<string,mixed>  $data
     */
    public function save(array $data): void
    {
        $values = [
            'landing_custom_css' => $this->sanitizeCss((string) ($data['landing_custom_css'] ?? '')),
            'landing_custom_js' => $this->sanitizeJs((string) ($data['landing_custom_js'] ?? '')),
            'landing_custom_js_enabled' => ! empty($data['landing_custom_js_enabled']) ? '1' : '0',
        ];
        foreach ($values as $key => $value) {
            if ($key !== 'landing_custom_js_enabled' && trim($value) === '') {
                SaasCmsSetting::where('key', $key)->delete();
                continue;
            }
            SaasCmsSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    public function reset(): void
    {
        SaasCmsSetting::whereIn('key', self::KEYS)->delete();
    }

    public function sanitizeCss(string $css): string
    {
        if (trim($css) === '') {
            return '';
        }
        // Buang komentar, @import, ekspresi skrip/behavior, dan URL skema berbahaya.
        $css = preg_replace('#/\*.*?\*/#s', '', $css) ?? '';
        $css = preg_replace('/@import[^;]*(;|$)/i', '', $css) ?? '';
        $css = preg_replace('/expression\s*\(/i', '(', $css) ?? '';
        $css = preg_replace('/\b(behavior|moz-binding)\s*:[^;}]*/i', '', $css) ?? '';
        $css = preg_replace('/url\s*\(\s*(["\']?)\s*(javascript|data|vbscript|file):[^)]*\)/i', 'none', $css) ?? '';
        $css = str_ireplace(['</style', '<style', '<'], '', $css);
        $css = str_replace("\0", '', $css);

        return trim($css);
    }

    public function sanitizeJs(string $js): string
    {
        if (trim($js) === '') {
            return '';
        }
        $js = str_replace("\0", '', $js);
        // Cegah keluar dari elemen <script> saat dirender.
        $js = preg_replace('/<\/\s*script/i', '<\/script', $js) ?? '';
        $js = preg_replace('/<\s*script/i', '\x3cscript', $js) ?? '';

        return trim($js);
    }
}
