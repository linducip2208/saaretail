<?php

namespace App\Http\Middleware\Saas;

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

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(preg_replace('/:\d+$/', '', (string) $request->getHost()));

        $tenant = null;
        try {
            $record = TenantDomain::where('domain', $host)->first();
            if ($record) {
                $tenant = $record->tenant;
            } elseif ($slug = $request->header('X-Tenant-Slug')) {
                $slug = strtolower(trim((string) $slug));
                if (\App\Services\Saas\TenantProvisioner::validSlug($slug)) {
                    $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->first();
                }
            }
        } catch (\Throwable) {
            // Tabel SaaS belum ada (mis. testing sqlite fresh): anggap central.
            $tenant = null;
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
