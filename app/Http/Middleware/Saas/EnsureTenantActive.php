<?php

namespace App\Http\Middleware\Saas;

use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pastikan request bertenant hanya untuk tenant ACTIVE.
 * Gagal = 404 generik (tanpa enumerasi tenant orang lain).
 */
class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        // Tanpa konteks tenant (central/instalasi tunggal): lolos.
        if (! $tenant) {
            return $next($request);
        }
        if ($tenant->status !== 'active') {
            abort(404);
        }
        return $next($request);
    }
}
