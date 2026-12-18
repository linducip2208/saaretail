<?php

namespace App\Http\Middleware\Saas;

use App\Services\Saas\EntitlementService;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validasi entitlement produk untuk API Core. Produk diambil dari
 * parameter route {product} atau header X-Product. Wajib aktif di tenant.
 */
class EnsureProductEntitlement
{
    public function __construct(private EntitlementService $entitlements) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        $slug = $request->route('product') ?? $request->header('X-Product') ?? $request->input('product_slug');
        if (! $tenant || ! is_string($slug) || $slug === '') {
            return response()->json(['message' => 'Produk wajib ditentukan (X-Product).', 'code' => 'PRODUCT_REQUIRED'], 400);
        }
        $slug = strtolower(trim($slug));
        if (! $this->entitlements->hasProduct($tenant, $slug)) {
            return response()->json([
                'message' => 'Tenant tidak memiliki entitlement untuk produk ini.',
                'code' => 'PRODUCT_NOT_ENTITLED',
                'product' => $slug,
            ], 403);
        }
        $branchId = $request->attributes->get('tenant_branch_id');
        if ($branchId && ! $this->entitlements->outletAllowedForProduct($tenant, $slug, (int) $branchId)) {
            return response()->json([
                'message' => 'Cabang ini tidak tercakup langganan aplikasi '.$slug.'.',
                'code' => 'BRANCH_NOT_ENTITLED',
                'product' => $slug,
            ], 403);
        }
        $request->attributes->set('tenant_product', $slug);

        return $next($request);
    }
}
