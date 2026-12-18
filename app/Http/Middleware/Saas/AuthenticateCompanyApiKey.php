<?php

namespace App\Http\Middleware\Saas;

use App\Models\Saas\CompanyApiKey;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use App\Support\Saas\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi server-to-server menggunakan Company API key (hash SHA-256).
 * Key hanya dikirim lewat header X-Api-Key, tidak pernah lewat query/log.
 */
class AuthenticateCompanyApiKey
{
    public function __construct(private TenantDatabaseManager $db) {}

    public function handle(Request $request, Closure $next): Response
    {
        $plain = trim((string) $request->header('X-Api-Key', ''));
        if ($plain === '' || ! str_starts_with($plain, 'sk_live_')) {
            return response()->json(['message' => 'API key diperlukan.', 'code' => 'API_KEY_REQUIRED'], 401);
        }
        $key = CompanyApiKey::where('key_hash', hash('sha256', $plain))->whereNull('revoked_at')->first();
        if (! $key) {
            return response()->json(['message' => 'API key tidak valid/dicabut.', 'code' => 'API_KEY_INVALID'], 401);
        }
        $tenant = Tenant::find($key->tenant_id);
        if (! $tenant || $tenant->status !== 'active') {
            return response()->json(['message' => 'Tenant untuk API key tidak aktif.', 'code' => 'TENANT_INACTIVE'], 403);
        }
        $hinted = strtolower(trim((string) $request->header('X-Tenant-Slug', '')));
        if ($hinted !== '' && $hinted !== strtolower((string) $tenant->slug)) {
            return response()->json(['message' => 'API key bukan milik tenant yang diminta.', 'code' => 'API_KEY_TENANT_MISMATCH'], 403);
        }
        $key->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_key', $key);
        $request->attributes->set('api_key_tenant', $tenant);
        $request->attributes->set('tenant', $tenant);
        TenantContext::set($tenant);
        $this->db->useTenant($tenant->fresh());
        try {
            return $next($request);
        } finally {
            $this->db->restoreCentral();
        }
    }
}
