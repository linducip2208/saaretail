<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sinkronisasi kurs dari API JSON eksternal yang dikonfigurasi lewat env
 * (tanpa provider hardcode). Respons didukung:
 * - { "base": "USD", "rates": { "IDR": 16000, "SGD": 1.35, ... } }
 * - { "rates": { ... } } dengan basis default config (IDR)
 * - { "USD": 16000, "SGD": 12000 } (map kode => nilai tukar terhadap IDR)
 *
 * Semua kurs disimpan relatif terhadap rupiah (IDR) pada tabel exchange_rates.
 */
class ExchangeRateSyncService
{
    /**
     * Sinkronisasi berlapis: coba provider utama lalu provider fallback.
     *
     * @return array{date:string,base:string,saved:array<string,float>,count:int,provider:string,attempts:int,failed_providers:list<string>}
     */
    public function sync(?string $date = null): array
    {
        $providers = $this->providers();
        if ($providers === []) {
            throw new RuntimeException('URL API kurs belum dikonfigurasi (SAAS_EXCHANGE_RATE_URL).');
        }
        $errors = [];
        foreach ($providers as $index => $provider) {
            try {
                $result = $this->syncFrom($provider, $date);
                $result['provider'] = $provider['name'];
                $result['attempts'] = $index + 1;
                $result['failed_providers'] = $errors;

                return $result;
            } catch (\Throwable $e) {
                $errors[] = $provider['name'].': '.$e->getMessage();
                Log::warning('Sinkron kurs provider '.$provider['name'].' gagal: '.$e->getMessage());
            }
        }
        throw new RuntimeException('Semua provider kurs gagal: '.implode('; ', $errors));
    }

    /** @return list<array{name:string,url:string,api_key:string,key_param:string,rates_path:string,base:string}> */
    private function providers(): array
    {
        $rows = [];
        $primary = (array) config('saas.exchange_rate_sync', []);
        $candidates = [
            'primary' => $primary,
            'fallback' => (array) config('saas.exchange_rate_sync.fallback', []),
        ];
        $extra = config('saas.exchange_rate_sync.extra_providers', []);
        if (is_array($extra)) {
            foreach (array_values($extra) as $i => $cfg) {
                if (is_array($cfg)) {
                    $candidates['provider-'.($i + 3)] = $cfg;
                }
            }
        }
        foreach ($candidates as $name => $cfg) {
            $url = trim((string) ($cfg['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $rows[] = [
                'name' => trim((string) ($cfg['name'] ?? $name)) ?: $name,
                'url' => $url,
                'api_key' => trim((string) ($cfg['api_key'] ?? '')),
                'key_param' => trim((string) ($cfg['key_param'] ?? 'apikey')),
                'rates_path' => trim((string) ($cfg['rates_path'] ?? 'rates')),
                'base' => trim((string) ($cfg['base'] ?? 'IDR')),
            ];
        }

        return $rows;
    }

    /**
     * @param  array{name:string,url:string,api_key:string,key_param:string,rates_path:string,base:string}  $provider
     * @return array{date:string,base:string,saved:array<string,float>,count:int}
     */
    private function syncFrom(array $provider, ?string $date = null): array
    {
        $query = ($provider['api_key'] !== '' && $provider['key_param'] !== '')
            ? [$provider['key_param'] => $provider['api_key']] : [];
        $response = Http::timeout(15)->acceptJson()->get($provider['url'], $query);
        if (! $response->successful()) {
            throw new RuntimeException('API kurs merespons HTTP '.$response->status().'.');
        }
        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Respons API kurs bukan JSON yang valid.');
        }

        $path = $provider['rates_path'];
        $rates = $path !== '' ? data_get($json, $path) : $json;
        if (! is_array($rates) || $rates === []) {
            throw new RuntimeException('Format respons kurs tidak dikenali (daftar rates kosong).');
        }

        $base = strtoupper(trim((string) ($json['base'] ?? $json['base_code'] ?? ($provider['base'] ?: 'IDR'))));
        $idrPerBase = $base === 'IDR' ? 1.0 : (float) (($rates['IDR'] ?? null) ?? 0);
        if ($idrPerBase <= 0) {
            throw new RuntimeException('Kurs IDR untuk basis '.$base.' tidak tersedia di respons API.');
        }

        $date = $date ?: now()->toDateString();
        $saved = [];
        foreach ($rates as $code => $value) {
            $code = strtoupper(trim((string) $code));
            if (! preg_match('/^[A-Z]{3}$/', $code) || $code === 'IDR' || ! is_numeric($value)) {
                continue;
            }
            $value = (float) $value;
            if ($value <= 0) {
                continue;
            }
            // rates[kode] = unit kode per 1 base; IDR per 1 kode = idrPerBase / rates[kode].
            $rate = round($idrPerBase / $value, 4);
            if ($rate <= 0) {
                continue;
            }
            $existing = ExchangeRate::where('currency', $code)->whereDate('effective_date', $date)->first();
            if ($existing) {
                $existing->update(['rate' => $rate]);
            } else {
                ExchangeRate::create(['currency' => $code, 'rate' => $rate, 'effective_date' => $date]);
            }
            $saved[$code] = $rate;
        }

        if ($saved === []) {
            throw new RuntimeException('Tidak ada kurs valid yang dapat disimpan dari respons API.');
        }

        return ['date' => $date, 'base' => $base, 'saved' => $saved, 'count' => count($saved)];
    }
}
