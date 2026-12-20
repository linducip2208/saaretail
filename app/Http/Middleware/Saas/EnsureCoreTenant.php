<?php

namespace App\Http\Middleware\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\TenantMembership;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang API Core: tenant wajib berasal dari konteks tervalidasi
 * (subdomain/cookie/header API yang di-switch ResolveTenant) DAN
 * pengguna terautentikasi wajib punya membership aktif di tenant itu.
 *
 * Client tidak pernah bisa memilih tenant hanya dengan mengirim tenant_id;
 * header X-Tenant-Slug hanya memilih kandidat DB lalu otoritas tetap
 * membership pusat + token Sanctum tenant.
 */
class EnsureCoreTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        if (! $tenant) {
            return response()->json(['message' => 'Konteks tenant diperlukan.', 'code' => 'TENANT_REQUIRED'], 400);
        }
        if ($tenant->status !== 'active') {
            return response()->json(['message' => 'Tenant tidak aktif.', 'code' => 'TENANT_INACTIVE'], 403);
        }
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        $global = GlobalUser::where('email', strtolower((string) $user->email))->first();
        $membership = $global ? TenantMembership::where('tenant_id', $tenant->getKey())
            ->where('global_user_id', $global->getKey())
            ->where('active', true)->first() : null;
        if (! $membership || $global->isSuspended()) {
            return response()->json(['message' => 'Anda bukan anggota aktif tenant ini.', 'code' => 'TENANT_FORBIDDEN'], 403);
        }
        $request->attributes->set('tenant_membership', $membership);
        $request->attributes->set('tenant_global_user', $global);

        // Scope aplikasi per user: vertical path atau header X-Product.
        if (method_exists($user, 'canAccessProduct')) {
            $path = trim((string) $request->path(), '/');
            $segments = explode('/', $path);
            $scopedProduct = ($segments[0] ?? '') === 'api' && ($segments[1] ?? '') === 'v1' && ($segments[2] ?? '') === 'vertical'
                ? strtolower((string) ($segments[3] ?? ''))
                : '';
            if ($scopedProduct === '') {
                $scopedProduct = strtolower(trim((string) $request->header('X-Product', '')));
            }
            if ($scopedProduct !== '' && ! $user->canAccessProduct($scopedProduct)) {
                return response()->json([
                    'message' => 'Akun Anda tidak memiliki akses ke aplikasi ini.',
                    'code' => 'PRODUCT_FORBIDDEN',
                ], 403);
            }
        }

        // Validasi cabang opsional via X-Branch-Id terhadap DB tenant.
        $branchId = $request->header('X-Branch-Id');
        if ($branchId !== null && $branchId !== '') {
            $branch = DB::connection('tenant')->table('outlets')
                ->where('id', (int) $branchId)->where('active', true)->first();
            if (! $branch) {
                return response()->json(['message' => 'Cabang tidak ditemukan di tenant ini.', 'code' => 'BRANCH_FORBIDDEN'], 403);
            }
            $assigned = DB::connection('tenant')->table('user_outlet')
                ->where('user_id', $user->getKey())->pluck('outlet_id');
            if ($assigned->isNotEmpty() && ! $assigned->contains((int) $branchId)) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke cabang ini.', 'code' => 'BRANCH_FORBIDDEN'], 403);
            }
            $request->attributes->set('tenant_branch_id', (int) $branchId);
            $productHeader = $request->header('X-Product');
            if (is_string($productHeader) && $productHeader !== ''
                && ! app(\App\Services\Saas\EntitlementService::class)->outletAllowedForProduct($tenant, strtolower(trim($productHeader)), (int) $branchId)) {
                return response()->json([
                    'message' => 'Cabang ini tidak tercakup langganan aplikasi '.$productHeader.'. Tambahkan branch seat terlebih dahulu.',
                    'code' => 'BRANCH_NOT_ENTITLED',
                ], 403);
            }
        }

        return $next($request);
    }
}
