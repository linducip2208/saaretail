<?php

namespace App\Http\Middleware\Saas;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi granular Admin Platform berdasarkan permission role SaaS.
 * Superadmin selalu lolos; role lain wajib punya permission yang diminta
 * (atau wildcard `*`).
 */
class EnsureSaasPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::guard('saas')->user();
        if (! $user || ! $user->active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized.', 'code' => 'SAAS_ADMIN_REQUIRED'], 403);
            }
            return redirect()->to('/saas/masuk');
        }
        if (! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak memiliki izin: '.$permission, 'code' => 'SAAS_PERMISSION_DENIED'], 403);
            }
            abort(403, 'Anda tidak memiliki izin: '.$permission);
        }

        return $next($request);
    }
}
