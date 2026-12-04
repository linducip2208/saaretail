<?php

namespace App\Http\Middleware\Saas;

use App\Services\Saas\EntitlementService;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan status langganan pada rute tenant sensitif.
 * Suspended/expired = 402/403 eksplisit; data TIDAK dihapus.
 */
class CheckSubscription
{
    public function __construct(private EntitlementService $entitlements) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        // Tanpa konteks tenant (central/instalasi tunggal): lolos.
        if (! $tenant) {
            return $next($request);
        }
        if (! $this->entitlements->subscriptionActive($tenant)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Langganan tidak aktif. Hubungi pemilik tenant.', 'code' => 'SUBSCRIPTION_INACTIVE'], 402);
            }
            abort(402, 'Langganan tenant tidak aktif.');
        }
        return $next($request);
    }
}
