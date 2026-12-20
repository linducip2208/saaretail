<?php

namespace App\Http\Middleware\Saas;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scope aplikasi per user untuk API POS Retail.
 * Endpoint identitas (user/outlets/logout/tokens) dan endpoint vertikal
 * (yang punya guard produk sendiri) tetap diloloskan.
 */
class EnsureRetailProductAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! method_exists($user, 'canAccessProduct')) {
            return $next($request);
        }

        $path = trim((string) $request->path(), '/');
        $exempt = [
            'api/v1/user',
            'api/v1/outlets',
            'api/v1/logout',
            'api/v1/tokens',
        ];
        if (str_starts_with($path, 'api/v1/vertical/') || in_array($path, $exempt, true)) {
            return $next($request);
        }

        $headerProduct = strtolower(trim((string) $request->header('X-Product', '')));
        if ($headerProduct !== '') {
            if (! $user->canAccessProduct($headerProduct)) {
                return response()->json([
                    'message' => 'Akun Anda tidak memiliki akses ke aplikasi ini.',
                    'code' => 'PRODUCT_FORBIDDEN',
                ], 403);
            }

            return $next($request);
        }

        if (! $user->canAccessProduct('pos-retail')) {
            return response()->json([
                'message' => 'Akun Anda tidak memiliki akses ke aplikasi POS Retail.',
                'code' => 'PRODUCT_FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
