<?php

namespace App\Http\Middleware\Saas;

use App\Models\Saas\Tenant;
use App\Services\Saas\EntitlementService;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kuota API per plan (`plans.api_quota_monthly`). Dihitung per tenant
 * per bulan di cache; null = tanpa batas. Ditolak 402 API_QUOTA_EXCEEDED.
 */
class EnforceApiQuota
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        if (! $tenant) {
            return $next($request);
        }
        try {
            $cap = app(EntitlementService::class)->limit($tenant, 'api_quota_monthly');
        } catch (\Throwable) {
            $cap = null;
        }
        $key = 'api-quota:'.$tenant->getKey().':'.now()->format('Ym');
        if (! cache()->has($key)) {
            cache()->put($key, 0, now()->endOfMonth());
        }
        $used = (int) cache()->increment($key);
        $cap = ($cap === null || $cap === '' || ! is_numeric($cap)) ? null : (int) $cap;
        if ($cap !== null && $cap > 0) {
            try {
                app(\App\Services\Saas\PlanAlertService::class)->checkApiQuota($tenant, $used, $cap);
            } catch (\Throwable) {
            }
        }
        if ($cap !== null && $cap > 0 && $used > $cap) {
            return response()->json([
                'message' => 'Kuota API bulanan plan tercapai ('.$cap.').',
                'code' => 'API_QUOTA_EXCEEDED',
            ], 402);
        }
        $response = $next($request);
        if ($cap !== null && $cap > 0) {
            $response->headers->set('X-Api-Quota-Limit', (string) $cap);
            $response->headers->set('X-Api-Quota-Remaining', (string) max(0, $cap - $used));
        }

        return $response;
    }
}
