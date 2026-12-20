<?php

namespace App\Http\Middleware\Saas;

use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\TenantDatabaseManager;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otoritas tenant untuk request web: sesi + membership tervalidasi.
 *
 * Berjalan di grup web (SETELAH StartSession) — melengkapi ResolveTenant
 * global yang hanya memberi konteks awal (subdomain/header/cookie).
 * Fail-closed: sesi basi/tenant nonaktif/tanpa membership/langganan mati
 * = konteks dibersihkan + diarahkan ke pilih-toko/login.
 */
class EnsureTenantSession
{
    public function __construct(
        private TenantDatabaseManager $db,
        private EntitlementService $entitlements,
    ) {}

    /** Path yang tidak butuh konteks tenant. */
    private function isCentralPath(string $path): bool
    {
        foreach (['/login', '/logout', '/pilih-toko', '/daftar', '/register', '/verifikasi-email', '/lupa-password', '/atur-ulang-password', '/mfa', '/saas', '/portal', '/up', '/__pair', '/api', '/undangan'] as $c) {
            if ($path === $c || str_starts_with($path, $c.'/')) {
                return true;
            }
        }
        return false;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $path = '/'.ltrim((string) $request->path(), '/');
        if ($this->isCentralPath($path)) {
            return $next($request);
        }

        $tenantId = $request->session()->get('tenant_id');
        if (! $tenantId) {
            return $next($request);
        }

        $tenant = Tenant::where('id', $tenantId)->where('status', 'active')->first();
        if (! $tenant) {
            return $this->reject($request, 'Toko tidak tersedia.');
        }

        if (! $this->membershipValid($tenant)) {
            return $this->reject($request, 'Anda tidak lagi memiliki akses ke toko ini.');
        }

        try {
            $subscriptionOk = $this->entitlements->subscriptionActive($tenant->fresh());
        } catch (\Throwable) {
            $subscriptionOk = false;
        }
        if (! $subscriptionOk) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('pos/*')) {
                return response()->json(['message' => 'Langganan tidak aktif. Hubungi pemilik tenant.', 'code' => 'SUBSCRIPTION_INACTIVE'], 402);
            }
            abort(402, 'Langganan toko tidak aktif.');
        }

        $request->attributes->set('tenant', $tenant);
        if (! $this->entitlements->hasProduct($tenant, 'pos-retail')) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('pos/*')) {
                return response()->json(['message' => 'Produk POS Retail tidak aktif untuk tenant ini.', 'code' => 'PRODUCT_NOT_ENTITLED'], 403);
            }
            abort(403, 'Produk POS Retail tidak aktif untuk tenant ini.');
        }
        $this->db->useTenant($tenant);
        try {
            $this->enforceProductScope($request);

            return $next($request);
        } finally {
            $this->db->restoreCentral();
        }
    }

    /**
     * Scope aplikasi per user untuk permukaan POS Retail.
     * Workspace (/app/workspace*) dan tim (/app/team*) dikecualikan; route
     * vertikal (/app/workspace/vertical/{produk}) dicek di controller masing-masing.
     */
    private function enforceProductScope(Request $request): void
    {
        $user = Auth::user();
        if (! $user || ! method_exists($user, 'canAccessProduct')) {
            return;
        }
        $path = '/'.ltrim((string) $request->path(), '/');
        if ($path === '/app/workspace' || str_starts_with($path, '/app/workspace/')
            || $path === '/app/team' || str_starts_with($path, '/app/team/')) {
            return;
        }
        $isRetailSurface = $path === '/app' || str_starts_with($path, '/app/')
            || $path === '/pos' || str_starts_with($path, '/pos/')
            || str_starts_with($path, '/api/pos/');
        if ($isRetailSurface && ! $user->canAccessProduct('pos-retail')) {
            abort(403, 'Akun Anda tidak memiliki akses ke aplikasi POS Retail.');
        }
    }

    private function membershipValid(Tenant $tenant): bool
    {
        // Identitas pusat adalah otoritas: user central wajib aktif, tidak
        // ditangguhkan, dan punya membership aktif.
        $central = Auth::guard('central')->user();
        if ($central) {
            if ($central->isSuspended()) {
                Auth::guard('central')->logout();
                Auth::logout();
                return false;
            }
            return TenantMembership::where('tenant_id', $tenant->getKey())
                ->where('global_user_id', $central->getKey())
                ->where('active', true)
                ->exists();
        }
        // Sesi lama/test tanpa guard central: cocokkan email user web
        // di database tenant (switch seimbang, anti-bocor antar request).
        $webUser = Auth::user();
        if (! $webUser || empty($webUser->email)) {
            return false;
        }
        try {
            $this->db->useTenant($tenant);
            return (bool) \Illuminate\Support\Facades\DB::connection('tenant')
                ->table('users')->where('email', $webUser->email)->where('active', true)->exists();
        } catch (\Throwable) {
            return false;
        } finally {
            $this->db->restoreCentral();
        }
    }

    private function reject(Request $request, string $message): Response
    {
        $request->session()->forget('tenant_id');
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }
        if (Auth::guard('central')->check()) {
            return redirect('/pilih-toko')->withErrors(['tenant' => $message]);
        }
        return redirect('/login')->withErrors(['email' => $message]);
    }
}
