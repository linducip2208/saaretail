<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan global untuk seluruh respons web/API, termasuk
 * Content-Security-Policy berbasis nonce untuk respons HTML.
 *
 * Script inline/eksternal di Blade wajib memakai atribut
 * nonce="{{ csp_nonce() }}"; style inline masih diizinkan (banyak
 * komponen UI tema memakai style attribute). Handler atribut inline
 * (onclick/onsubmit/onchange/onerror) sudah direfaktor ke delegasi
 * addEventListener (public/app-assets/js/safe-ui.js) sehingga
 * script-src-attr dikunci ke 'none'.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        app()->instance('csp.nonce', $nonce);
        $request->attributes->set('csp_nonce', $nonce);

        /** @var Response $response */
        $response = $next($request);
        $headers = $response->headers;

        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];
        foreach ($defaults as $name => $value) {
            if (! $headers->has($name)) {
                $headers->set($name, $value);
            }
        }

        $contentType = (string) $headers->get('Content-Type', '');
        if (str_contains(strtolower($contentType), 'text/html') && ! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "script-src-elem 'self' 'nonce-{$nonce}'",
                "script-src-attr 'none'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob: https:",
                "font-src 'self' data: https:",
                "connect-src 'self' https:",
                "media-src 'self' data: https:",
                "frame-src 'self' https:",
                "worker-src 'self' blob:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self' https:",
                "frame-ancestors 'self'",
            ]));
        }

        return $response;
    }
}
