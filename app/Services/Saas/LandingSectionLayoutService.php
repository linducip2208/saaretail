<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasCmsSetting;

/**
 * Pengaturan urutan & visibilitas section bawaan landing dari CMS.
 * Diterapkan di sisi publik oleh skrip ringan yang memindahkan/menyembunyikan
 * elemen `[data-landing-section]`; section kustom tetap dikelola terpisah.
 */
class LandingSectionLayoutService
{
    public const KEY = 'landing_section_layout';

    /** @var array<string,string> */
    public const SECTIONS = [
        'hero' => 'Hero',
        'products' => 'Ekosistem Produk',
        'architecture' => 'Arsitektur & Fitur',
        'trust' => 'Trust Strip (minimal/bold)',
        'blueprint' => 'Blueprint Fitur',
        'pricing' => 'Paket & Harga',
        'addons' => 'Add-on',
        'insights' => 'Artikel & Wawasan',
        'testimonials' => 'Testimoni',
        'faq' => 'FAQ',
        'contact' => 'Kontak',
        'custom' => 'Section Kustom',
        'cta' => 'CTA Akhir',
    ];

    /**
     * @param  array<string,string>|null  $stored
     * @return list<array{key:string,label:string,visible:bool}>
     */
    public function layout(?array $stored = null): array
    {
        $stored ??= $this->loadSettings();
        $rows = json_decode((string) ($stored[self::KEY] ?? ''), true);

        return $this->normalize(is_array($rows) ? $rows : []);
    }

    /** @param array<int,mixed> $rows */
    public function save(array $rows): void
    {
        $layout = $this->normalize($rows);
        SaasCmsSetting::updateOrCreate(
            ['key' => self::KEY],
            ['value' => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        );
    }

    public function reset(): void
    {
        SaasCmsSetting::where('key', self::KEY)->delete();
    }

    /** @return array<string,string> */
    private function loadSettings(): array
    {
        try {
            return SaasCmsSetting::pluck('value', 'key')->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  array<int,mixed>  $rows
     * @return list<array{key:string,label:string,visible:bool}>
     */
    private function normalize(array $rows): array
    {
        $seen = [];
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $key = (string) ($row['key'] ?? '');
            if (! array_key_exists($key, self::SECTIONS) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = [
                'key' => $key,
                'label' => self::SECTIONS[$key],
                'visible' => array_key_exists('visible', $row) ? (bool) $row['visible'] : true,
            ];
        }
        foreach (self::SECTIONS as $key => $label) {
            if (! isset($seen[$key])) {
                $out[] = ['key' => $key, 'label' => $label, 'visible' => true];
            }
        }

        return $out;
    }
}
