<?php

namespace App\Http\Middleware\Saas;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate limit per API key / tenant untuk API Core v1.
 * Berbeda dari throttle IP global: setiap key punya bucket sendiri dan
 * dapat dikonfigurasi lewat `company_api_keys.rate_limit_per_minute`.
 */
class ThrottleCoreApiKey
{
    public function handle(Request $request, Closure $next, int $weight = 1): Response
    {
        $key = $request->attributes->get('api_key');
        $tenant = $request->attributes->get('api_key_tenant') ?? $request->attributes->get('tenant');

        $limit = (int) ($key?->rate_limit_per_minute
            ?? config('saas.core_api_rate_limit_per_minute', 120));
        $limit = max(1, $limit);
        $weights = (array) config('saas.core_api_route_weights', []);
        $weight = max(1, $weight, (int) ($weights[$request->path()] ?? 1));

        $bucket = 'core-api:'.($key?->getKey() ? 'key:'.($key->getKey()).':tenant:'.$key->tenant_id : 'tenant:'.($tenant?->getKey() ?? $request->ip()));

        if (RateLimiter::tooManyAttempts($bucket, $limit)) {
            $retryAfter = RateLimiter::availableIn($bucket);

            return response()->json([
                'message' => 'Terlalu banyak request API. Coba lagi dalam '.$retryAfter.' detik.',
                'code' => 'RATE_LIMITED',
            ], 429, [
                'Retry-After' => (string) $retryAfter,
                'X-RateLimit-Limit' => (string) $limit,
                'X-RateLimit-Remaining' => '0',
            ]);
        }

        $hits = RateLimiter::hit($bucket, 60, $weight);

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) max(0, $limit - $hits));

        return $response;
    }
}
