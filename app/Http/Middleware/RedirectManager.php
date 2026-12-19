<?php

namespace App\Http\Middleware;

use App\Models\Saas\SaasRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirect manager publik: aturan path -> target (301/302/307/308) dari CMS.
 * Tidak menyentuh area admin/API/auth; query string asli dipertahankan.
 */
class RedirectManager
{
    private const RESERVED_PREFIXES = [
        '/saas', '/api', '/app', '/pos', '/__pair', '/.well-known', '/login', '/logout',
        '/daftar', '/register', '/lanjut', '/verifikasi', '/up', '/docs', '/manifest', '/sw.js',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }
        $path = '/'.ltrim($request->path(), '/');
        if ($path === '/') {
            return $next($request);
        }
        foreach (self::RESERVED_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return $next($request);
            }
        }
        try {
            $redirect = SaasRedirect::where('source_path', $path)->where('active', true)->first();
        } catch (\Throwable) {
            return $next($request);
        }
        if (! $redirect || $redirect->target_url === $path) {
            return $next($request);
        }
        $target = (string) $redirect->target_url;
        $query = $request->getQueryString();
        if ($query) {
            $target .= (str_contains($target, '?') ? '&' : '?').$query;
        }
        try {
            $redirect->increment('hits');
        } catch (\Throwable) {
            // Hit counter opsional.
        }

        return redirect()->to($target, (int) $redirect->status_code);
    }
}
