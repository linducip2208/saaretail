<?php

namespace App\Http\Middleware\Saas;

use App\Models\Saas\TenantBrandingProfile;
use App\Models\Saas\TenantDomain;
use App\Services\Saas\TenantDatabaseManager;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolusi tenant dari host (subdomain/domain kustom) atau header
 * X-Tenant-Slug untuk klien tepercaya. Fail-closed: host tak dikenal
 * = konteks central (bukan tenant orang lain).
 *
 * Berjalan SEBELUM RequirePair agar request bertenant memakai langganan,
 * bukan file lock lisensi single-install.
 */
class ResolveTenant
{
    public function __construct(private TenantDatabaseManager $db) {}

    /**
     * Baca slug tenant dari cookie. Middleware ini berjalan global (sebelum
     * EncryptCookies grup web), sehingga nilai web masih terenkripsi:
     * coba dekripsi dulu, fallback ke plain (test / klien non-browser).
     */
    private function cookieSlug(Request $request): ?string
    {
        $raw = $request->cookies->get('tenant_slug');
        if (! is_string($raw) || $raw === '') {
            return null;
        }
        // Cookie terenkripsi: coba kedua mode serialize (browser vs test),
        // lalu buang prefix CookieValuePrefix seperti EncryptCookies.
        $keys = app('encrypter')->getAllKeys();
        foreach ([true, false] as $unserialize) {
            try {
                $decrypted = app('encrypter')->decrypt($raw, $unserialize);
                if (is_string($decrypted) && trim($decrypted) !== '') {
                    // Buang prefix bila ada; tanpa prefix pakai apa adanya.
                    $clean = \Illuminate\Cookie\CookieValuePrefix::validate('tenant_slug', $decrypted, $keys)
                        ?? $decrypted;
                    $clean = strtolower(trim((string) $clean));
                    if ($clean !== '') {
                        return $clean;
                    }
                }
            } catch (\Throwable) {
            }
        }
        $plain = strtolower(trim($raw));
        return $plain !== '' ? $plain : null;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(preg_replace('/:\d+$/', '', (string) $request->getHost()));

        $tenant = null;
        try {
            $record = TenantDomain::where('domain', $host)->first();
            if ($record) {
                $tenant = $record->tenant;
            } else {
                // Custom domain white-label tenant (hanya yang sudah terverifikasi).
                $profile = $host !== '' ? TenantBrandingProfile::where('custom_domain', $host)
                    ->whereNotNull('domain_verified_at')->where('active', true)->first() : null;
                if ($profile && $profile->tenant) {
                    $tenant = $profile->tenant;
                } elseif ($request->is('api/*') && ($slug = $request->header('X-Tenant-Slug'))) {
                    $slug = strtolower(trim((string) $slug));
                    if (\App\Services\Saas\TenantProvisioner::validSlug($slug)) {
                        $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->first();
                    }
                }
            }
        } catch (\Throwable) {
            // Tabel SaaS belum ada (mis. testing sqlite fresh): anggap central.
            $tenant = null;
        }

        if (! $tenant && ($cookieSlug = $this->cookieSlug($request))) {
            // Mode satu domain (tanpa subdomain per tenant): pilihan toko
            // tersimpan di cookie httpOnly saat login. Subdomain & header
            // tetap didahulukan bila ada (kompatibel mundur).
            if (\App\Services\Saas\TenantProvisioner::validSlug($cookieSlug)) {
                try {
                    $tenant = \App\Models\Saas\Tenant::where('slug', $cookieSlug)->first();
                } catch (\Throwable) {
                    $tenant = null;
                }
            }
        }

        if ($tenant) {
            // Path central SaaS tidak pernah di-switch ke database tenant.
            $path = '/'.ltrim((string) $request->path(), '/');
            foreach (['/saas', '/daftar', '/verifikasi', '/api/v1/webhooks/saas', '/__pair', '/up'] as $c) {
                if ($path === $c || str_starts_with($path, $c.'/')) {
                    $tenant = null;
                    break;
                }
            }
        }

        if ($tenant) {
            $request->attributes->set('tenant', $tenant);
            $this->db->useTenant($tenant);
        } else {
            TenantContext::clear();
        }

        try {
            return $next($request);
        } finally {
            if ($tenant) {
                $this->db->restoreCentral();
            }
        }
    }
}
