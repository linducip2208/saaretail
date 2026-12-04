<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dashboard default = /app (full POS Retail, standalone Blade).
 * Redirect HTTP biasa (bukan Livewire navigate) supaya <script> vendor
 * (Bootstrap dropdown, Chart.js) selalu dieksekusi browser.
 *
 * Single UI Tillora: TIDAK ada pengecualian ?panel=1. Semua /admin
 * diarahkan ke /app (lapisan global RedirectAdminToTillora menangani
 * path bersarang). Middleware ini bertahan sebagai jaring pengaman
 * untuk rute admin lama.
 */
class RedirectAdminHomeToApp
{
    public function handle(Request $request, Closure $next): Response
    {
        // Single UI: tanpa pengecualian ?panel=1.
        if ($request->is('admin')) {
            return redirect('/app');
        }

        return $next($request);
    }
}
