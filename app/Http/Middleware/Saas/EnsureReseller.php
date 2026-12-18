<?php

namespace App\Http\Middleware\Saas;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard dashboard reseller: user guard `saas` dengan role reseller
 * (atau superadmin untuk melihat). User tenant biasa tidak boleh masuk.
 */
class EnsureReseller
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('saas')->user();
        if (! $user || ! $user->active) {
            return redirect()->to('/saas/masuk');
        }
        $slug = $user->role?->slug;
        if (! in_array($slug, ['reseller', 'superadmin'], true)) {
            abort(403, 'Area khusus reseller.');
        }

        return $next($request);
    }
}
