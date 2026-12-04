<?php

namespace App\Http\Middleware\Saas;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard superadmin SaaS (guard `saas`), terpisah dari admin toko.
 * Tanpa akses ke data transaksi tenant (hanya metadata + operasi resmi).
 */
class EnsureSaasAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('saas')->user();
        if (! $user || ! $user->active || ! $user->isSuperadmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Unauthorized.', 'code' => 'SAAS_ADMIN_REQUIRED'], 403);
            }
            return redirect()->to('/saas/masuk');
        }
        return $next($request);
    }
}
