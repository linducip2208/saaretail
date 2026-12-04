<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\ChecksLicenseBypass;
use App\Services\LicenseClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate lisensi untuk seluruh route API (`/api/*`).
 *
 * Web sudah dijaga RequirePair, tetapi grup `api` tidak melewati middleware
 * web — sehingga tanpa middleware ini backend bisa dipakai lewat API tanpa
 * pairing. Respons sengaja JSON 403 (bukan redirect) agar klien Flutter bisa
 * menampilkan pesan yang benar.
 *
 * Pengecualian: webhook pembayaran/marketplace tetap boleh masuk walau
 * lisensi sedang tidak valid, supaya status pembayaran yang sudah terlanjur
 * dibayar tidak menggantung. Endpoint webhook hanya meng-update status.
 */
class RequirePairApi
{
    use ChecksLicenseBypass;

    public function __construct(private LicenseClient $client) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Request bertenant memakai langganan SaaS, bukan file lock lisensi.
        if (\App\Support\Saas\TenantContext::get() || $request->attributes->get('tenant')) {
            return $next($request);
        }

        if ($this->devBypass($request)) {
            return $next($request);
        }

        $path = '/'.ltrim($request->path(), '/');

        if (str_starts_with($path, '/api/v1/webhooks')) {
            return $next($request);
        }

        $domain = strtolower($request->getHost());
        $data   = $this->client->verify($domain);

        if ($data) {
            $request->attributes->set('license', $data);

            return $next($request);
        }

        return response()->json([
            'message' => 'Instalasi ini belum terpasang lisensi. Buka /__pair di browser untuk aktivasi.',
            'code'    => 'LICENSE_REQUIRED',
        ], 403);
    }
}
