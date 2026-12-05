<?php

namespace App\Console\Commands;

use App\Services\BrandService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Tulis ulang public/manifest.json dari identitas brand aktif
 * (nama + warna tema). Dijalankan otomatis setiap brand disimpan,
 * dan manual via `php artisan app:refresh-pwa-manifest` (deploy).
 * File tetap statis agar NB serving + test aset tidak berubah.
 */
class RefreshPwaManifest extends Command
{
    protected $signature = 'app:refresh-pwa-manifest';

    protected $description = 'Regenerate public/manifest.json from the active brand identity';

    public function handle(): int
    {
        $path = public_path('manifest.json');
        // Suite pengujian menyimpan brand berkali-kali (warna acak per tes):
        // tulis ke temp agar pohon kerja tidak kotor oleh manifest generasian
        // tes. Struktur manifest asli tetap diuji dari file ter-commit.
        if (app()->runningUnitTests()) {
            $path = sys_get_temp_dir().'/manifest.test.json';
            if (! file_exists($path)) {
                @copy(public_path('manifest.json'), $path);
            }
        }
        if (! File::exists($path)) {
            $this->error('public/manifest.json tidak ditemukan.');

            return self::FAILURE;
        }

        $manifest = json_decode((string) File::get($path), true);
        if (! is_array($manifest)) {
            $this->error('manifest.json bukan JSON valid.');

            return self::FAILURE;
        }

        $name = (string) (BrandService::get('business_name', 'POS Retail') ?: 'POS Retail');
        $manifest['name'] = $name . ' - Kasir Modern';
        $manifest['short_name'] = mb_substr($name, 0, 12) ?: 'POS Retail';
        $manifest['description'] = 'Sistem Kasir Modern ' . $name;
        $manifest['theme_color'] = (string) (BrandService::color('primary_color') ?: '#4f46e5');

        File::put($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        $this->info('manifest.json diperbarui dari brand: ' . $name . '.');

        return self::SUCCESS;
    }
}
