<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasCmsSetting;
use Illuminate\Support\Str;

/**
 * Form builder field kustom untuk form kontak landing (disimpan di setting CMS).
 * Field kustom ditambahkan di samping field dasar (nama/email/telepon/perusahaan/pesan);
 * key dinormalisasi snake_case, unik, dan tidak boleh menimpa field inti/atribusi.
 */
class LandingFormService
{
    public const KEY = 'landing_contact_fields';

    public const TYPES = [
        'text' => 'Teks singkat',
        'email' => 'Email',
        'tel' => 'Telepon / WhatsApp',
        'textarea' => 'Teks panjang',
        'select' => 'Pilihan (dropdown)',
    ];

    private const RESERVED_KEYS = [
        'name', 'email', 'phone', 'company', 'message', 'website', 'product_slug',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'referrer', 'landing_page', 'visitor_id', '_token', 'id', 'status', 'source',
    ];

    /**
     * Semua field tersimpan (untuk editor admin).
     *
     * @param  array<string,string>|null  $stored
     * @return list<array{id:string,key:string,label:string,type:string,required:bool,active:bool,placeholder:string,options:list<string>}>
     */
    public function fields(?array $stored = null): array
    {
        $stored ??= $this->loadSettings();
        $decoded = json_decode((string) ($stored[self::KEY] ?? ''), true);

        return is_array($decoded) ? $this->normalize($decoded) : [];
    }

    /** @param array<string,string>|null $stored @return list<array<string,mixed>> */
    public function activeFields(?array $stored = null): array
    {
        return array_values(array_filter($this->fields($stored), fn (array $f) => $f['active']));
    }

    /** @param array<int,array<string,mixed>> $rows */
    public function save(array $rows): void
    {
        $fields = array_values(array_filter($this->normalize($rows), fn (array $f) => $f['label'] !== ''));
        if ($fields === []) {
            SaasCmsSetting::where('key', self::KEY)->delete();

            return;
        }
        SaasCmsSetting::updateOrCreate(
            ['key' => self::KEY],
            ['value' => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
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
     * @return list<array{id:string,key:string,label:string,type:string,required:bool,active:bool,placeholder:string,options:list<string>}>
     */
    private function normalize(array $rows): array
    {
        $out = [];
        $usedKeys = [];
        foreach ($rows as $row) {
            if (! is_array($row) || count($out) >= 20) {
                continue;
            }
            $label = Str::limit(trim(strip_tags((string) ($row['label'] ?? ''))), 120, '');
            if ($label === '') {
                continue;
            }
            $type = (string) ($row['type'] ?? 'text');
            if (! array_key_exists($type, self::TYPES)) {
                $type = 'text';
            }
            $options = [];
            if ($type === 'select') {
                $rawOptions = $row['options'] ?? '';
                $parts = is_array($rawOptions) ? $rawOptions : preg_split('/\r\n|\r|\n|,/', (string) $rawOptions);
                foreach ($parts ?: [] as $part) {
                    $opt = Str::limit(trim(strip_tags((string) $part)), 80, '');
                    if ($opt !== '' && ! in_array($opt, $options, true)) {
                        $options[] = $opt;
                    }
                    if (count($options) >= 20) {
                        break;
                    }
                }
                if ($options === []) {
                    $type = 'text';
                }
            }
            $key = $this->normalizeKey((string) ($row['key'] ?? ''), $usedKeys, $label);
            $usedKeys[] = $key;
            $rawId = (string) ($row['id'] ?? '');
            $out[] = [
                'id' => preg_match('/^[A-Za-z0-9_-]{6,64}$/', $rawId) ? $rawId : (string) Str::uuid(),
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'required' => ! empty($row['required']),
                'active' => array_key_exists('active', $row) ? (bool) $row['active'] : true,
                'placeholder' => Str::limit(trim(strip_tags((string) ($row['placeholder'] ?? ''))), 190, ''),
                'options' => $options,
            ];
        }

        return $out;
    }

    /** @param list<string> $used */
    private function normalizeKey(string $raw, array $used, string $label): string
    {
        $key = Str::slug($raw !== '' ? $raw : $label, '_');
        $key = preg_replace('/[^a-z0-9_]/', '', strtolower($key)) ?? '';
        $key = trim($key, '_');
        if ($key === '') {
            $key = 'field_'.substr(md5($label.microtime(true)), 0, 8);
        }
        if (in_array($key, self::RESERVED_KEYS, true)) {
            $key = 'custom_'.$key;
        }
        $key = substr($key, 0, 28);
        $base = $key;
        $i = 2;
        while (in_array($key, $used, true)) {
            $key = substr($base, 0, 25).'_'.$i;
            $i++;
        }

        return $key;
    }
}
