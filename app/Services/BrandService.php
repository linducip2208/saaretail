<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Central brand configuration for the white label installation.
 *
 * One brand per installation (1 LICENSE = 1 DOMAIN = 1 BRAND).
 * Brand keys are ALWAYS global (outlet_id IS NULL) — per-outlet
 * brand overrides are ignored by design. Operational keys
 * (tax, receipt flags, outlet assignment) may still vary per outlet.
 *
 * Consumers: Tillora UI, login, marketing site, receipts,
 * public CMS views, Flutter brand API.
 */
class BrandService
{
    /** Keys that belong to the single global brand identity. */
    public const BRAND_KEYS = [
        'business_name',
        'legal_name',
        'primary_logo',
        'secondary_logo',
        'favicon',
        'primary_color',
        'secondary_color',
        'accent_color',
        'contact_email',
        'phone',
        'whatsapp',
        'address',
        'socials',
    ];

    public const DEFAULTS = [
        'primary_color' => '#4F46E5',
        'secondary_color' => '#1D4ED8',
        'accent_color' => '#F59E0B',
    ];

    /** Read a brand key (global only). Falls back to install defaults. */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $value = SystemSetting::where('key', $key)
                ->whereNull('outlet_id')
                ->value('value');
        } catch (\Throwable $e) {
            $value = null; // DB/table belum siap (fresh install) — pakai default.
        }

        if ($value !== null && $value !== '') {
            return $value;
        }

        return match ($key) {
            'business_name' => SystemSetting::getValue('app_name', config('app.name', 'POS Retail')),
            'whatsapp' => config('app.support_whatsapp', SystemSetting::getValue('whatsapp_number', '6281296052010')),
            'contact_email' => config('app.support_email', 'support@example.com'),
            'primary_color', 'secondary_color', 'accent_color' => self::DEFAULTS[$key] ?? $default,
            default => $default,
        };
    }

    /** Write a brand key (always global). */
    public static function set(string $key, mixed $value): void
    {
        SystemSetting::updateOrCreate(
            ['key' => $key, 'outlet_id' => null],
            ['value' => $value === null ? '' : (string) $value]
        );
    }

    /** Nama bisnis untuk chrome UI (header, title, footer, struk). */
    public static function name(): string
    {
        $wl = self::whiteLabelBrand();
        if ($wl && ! empty($wl['brand_name'])) {
            return (string) $wl['brand_name'];
        }

        return (string) (self::get('business_name', config('app.name', 'POS Retail')) ?: 'POS Retail');
    }

    /**
     * Brand white-label runtime (custom domain / tenant / reseller) yang
     * diterapkan ke chrome UI, login, dan API branding. Di-cache per request.
     */
    private static function whiteLabelBrand(): ?array
    {
        try {
            $request = request();
            if (! $request) {
                return null;
            }
            $cached = $request->attributes->get('white_label_brand');
            if (is_array($cached)) {
                return $cached;
            }
            $wl = app(\App\Services\Saas\WhiteLabelService::class);
            $host = strtolower((string) preg_replace('/:\d+$/', '', (string) $request->getHost()));
            $brand = $host !== '' ? $wl->brandForDomain($host) : null;
            if (! $brand && ($tenant = \App\Support\Saas\TenantContext::get())) {
                $brand = $wl->brandForTenant($tenant);
            }
            if (is_array($brand) && in_array($brand['source'] ?? '', ['tenant', 'reseller'], true)) {
                $request->attributes->set('white_label_brand', $brand);

                return $brand;
            }
        } catch (\Throwable) {
            // Tabel/konteks belum siap (fresh install) → brand default.
        }

        return null;
    }

    /** Full brand array for admin previews. */
    public static function all(): array
    {
        $out = [];
        foreach (self::BRAND_KEYS as $key) {
            $out[$key] = self::get($key);
        }
        $out['logo_url'] = self::logoUrl();
        $out['secondary_logo_url'] = self::secondaryLogoUrl();
        $out['favicon_url'] = self::faviconUrl();

        return $out;
    }

    /** Public-safe subset for the Flutter brand API (no secrets). */
    public static function toApiArray(): array
    {
        $business = (string) self::get('business_name');
        $arr = [
            'business_name' => $business,
            // Alias untuk klien yang memakai kunci generik `name`
            // (mis. layar "Cek toko" aplikasi kasir SaaS).
            'name' => $business,
            'legal_name' => (string) (self::get('legal_name') ?? ''),
            'logo_url' => self::logoUrl(),
            'favicon_url' => self::faviconUrl(),
            'primary_color' => self::color('primary_color'),
            'secondary_color' => self::color('secondary_color'),
            'accent_color' => self::color('accent_color'),
            'contact_email' => (string) self::get('contact_email'),
            'phone' => (string) (self::get('phone') ?? ''),
            'whatsapp' => (string) self::get('whatsapp'),
            'address' => (string) (self::get('address') ?? ''),
            'android_package' => (string) config('app.android_package', ''),
            'play_url' => (string) config('app.play_url', ''),
        ];
        if ($wl = self::whiteLabelBrand()) {
            $arr['business_name'] = $arr['name'] = (string) $wl['brand_name'];
            $arr['logo_url'] = $wl['logo_url'] ?? $arr['logo_url'];
            $arr['favicon_url'] = $wl['favicon_url'] ?? $arr['favicon_url'];
            $arr['primary_color'] = self::color('primary_color');
            $arr['secondary_color'] = self::color('secondary_color');
            $arr['accent_color'] = self::color('accent_color');
            $arr['contact_email'] = $wl['support_email'] ?? $wl['email_from_address'] ?? $arr['contact_email'];
            $arr['phone'] = $wl['support_phone'] ?? $arr['phone'];
            $arr['address'] = $wl['brand_description'] ?? $arr['address'];
            $arr['website_url'] = $wl['website_url'] ?? null;
            $arr['white_label_source'] = $wl['source'] ?? null;
            $arr['hide_platform_branding'] = (bool) ($wl['hide_platform_branding'] ?? false);
        }

        return $arr;
    }

    public static function color(string $key): string
    {
        if ($wl = self::whiteLabelBrand()) {
            $wlColor = (string) ($wl[$key] ?? '');
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $wlColor)) {
                return strtoupper($wlColor);
            }
        }
        $value = (string) self::get($key, self::DEFAULTS[$key] ?? '#4F46E5');

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtoupper($value) : strtoupper(self::DEFAULTS[$key] ?? '#4F46E5');
    }

    public static function logoUrl(): ?string
    {
        if ($wl = self::whiteLabelBrand()) {
            if (! empty($wl['logo_url'])) {
                return (string) $wl['logo_url'];
            }
        }

        return self::storedUrl((string) (self::get('primary_logo') ?? ''), SystemSetting::getLogoUrl(), '/assets/posretail/01-logo-posretail.png');
    }

    public static function secondaryLogoUrl(): ?string
    {
        return self::storedUrl((string) (self::get('secondary_logo') ?? ''), null, null);
    }

    public static function faviconUrl(): ?string
    {
        if ($wl = self::whiteLabelBrand()) {
            if (! empty($wl['favicon_url'])) {
                return (string) $wl['favicon_url'];
            }
        }

        return self::storedUrl((string) (self::get('favicon') ?? ''), null, '/assets/posretail/02-icon-android.png');
    }

    private static function storedUrl(string $stored, ?string $legacy, ?string $fallback): ?string
    {
        foreach ([$stored, $legacy] as $candidate) {
            if ($candidate && Storage::disk('public')->exists($candidate)) {
                return asset('storage/'.$candidate);
            }
        }

        return $fallback;
    }

    /** First-run checklist: brand items the buyer still needs to fill. */
    public static function missingItems(): array
    {
        $missing = [];
        if (! self::get('legal_name')) {
            $missing[] = 'Nama perusahaan / badan hukum (legal_name) belum diisi.';
        }
        if (! self::get('primary_logo') && ! SystemSetting::getLogoUrl()) {
            $missing[] = 'Logo utama belum diunggah (gunakan logo bawaan sementara).';
        }
        if (! self::get('favicon')) {
            $missing[] = 'Favicon belum diunggah (gunakan ikon bawaan sementara).';
        }
        if (! self::get('contact_email') || self::get('contact_email') === 'support@example.com') {
            $missing[] = 'Email kontak belum disesuaikan dengan bisnis Anda.';
        }
        if (! self::get('address')) {
            $missing[] = 'Alamat bisnis belum diisi.';
        }

        return $missing;
    }
}
