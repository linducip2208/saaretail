<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'nullable|string',
            'tenant_slug' => 'nullable|string|max:32',
        ]);
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $auth = app(\App\Services\Saas\CentralAuthService::class);
        $out = $auth->authenticate($email, $password, $request->ip());

        if ($out['status'] === 'locked') {
            return response()->json(['message' => 'Terlalu banyak percobaan. Coba lagi nanti.'], 429);
        }
        if (in_array($out['status'], ['invalid', 'suspended'], true)) {
            // Instalasi tunggal legacy: coba database default langsung.
            if ($this->isSingleDbInstall()) {
                $user = $this->attemptLegacy($request);
                if ($user) {
                    return $this->tokenResponse($request, $user);
                }
            }
            return response()->json(['message' => 'Kredensial tidak valid.'], 422);
        }

        /** @var \App\Models\Saas\GlobalUser $global */
        $global = $out['user'];
        if (! $global->hasVerifiedEmail()) {
            return response()->json(['message' => 'Verifikasi email Anda terlebih dahulu.', 'code' => 'EMAIL_UNVERIFIED'], 403);
        }
        if ($global->mfa_enabled) {
            return response()->json(['message' => 'Verifikasi MFA diperlukan di aplikasi web.', 'code' => 'MFA_REQUIRED'], 403);
        }
        $memberships = $auth->memberships($global->fresh());
        if ($memberships->isEmpty()) {
            // Tanpa keanggotaan: instalasi tunggal legacy.
            $user = $this->attemptLegacy($request);
            if ($user) {
                return $this->tokenResponse($request, $user);
            }
            return response()->json(['message' => 'Akun tidak terdaftar di tenant mana pun.'], 422);
        }

        // Header/subdomain eksplisit (klien mobile) wajib termasuk keanggotaan.
        $hinted = strtolower(trim((string) ($request->input('tenant_slug') ?? $request->header('X-Tenant-Slug', ''))));
        if ($hinted !== '') {
            $membership = $memberships->first(fn ($m) => strtolower((string) $m->tenant?->slug) === $hinted);
            if (! $membership) {
                return response()->json(['message' => 'Toko tidak tersedia untuk akun ini.', 'code' => 'TENANT_FORBIDDEN'], 403);
            }
            return $this->tokenForMembership($request, $membership, $global);
        }

        if ($memberships->count() === 1) {
            return $this->tokenForMembership($request, $memberships->first(), $global);
        }

        // Multi-tenant tanpa pilihan: klien menampilkan pemilih toko.
        return response()->json([
            'message' => 'Pilih toko untuk melanjutkan.',
            'code' => 'MULTIPLE_TENANTS',
            'tenants' => $memberships->map(fn ($m) => [
                'slug' => $m->tenant->slug,
                'company_name' => $m->tenant->company_name,
                'role' => $m->role,
            ])->values(),
        ], 409);
    }

    private function isSingleDbInstall(): bool
    {
        try {
            return ! \App\Models\Saas\Tenant::query()->exists();
        } catch (\Throwable) {
            return true;
        }
    }

    private function attemptLegacy(Request $request): ?\App\Models\User
    {
        // Tanpa session (API stateless): verifikasi langsung via provider.
        try {
            $provider = Auth::createUserProvider(config('auth.guards.api.provider'));
            $user = $provider->retrieveByCredentials([
                'email' => $request->input('email'), 'active' => true,
            ]);
            if ($user && $provider->validateCredentials($user, ['password' => $request->input('password')])) {
                return $user;
            }
            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function tokenResponse(Request $request, \App\Models\User $user): JsonResponse
    {
        $deviceName = $request->input('device_name', 'Flutter App');
        $token = $user->createToken($deviceName, ['pos-access', $user->role ?? 'kasir'])->plainTextToken;
        return response()->json(['token' => $token, 'user' => self::userPayload($user)]);
    }

    private function tokenForMembership(Request $request, \App\Models\Saas\TenantMembership $membership, \App\Models\Saas\GlobalUser $global): JsonResponse
    {
        // Sinkron direktori dulu (konteks central), baru switch ke tenant.
        app(\App\Services\Saas\CentralAuthService::class)->syncDirectory($membership->tenant, $global->email);
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($membership->tenant->fresh());
        try {
            $user = \App\Models\User::where('email', $global->email)->where('active', true)->first();
            if (! $user) {
                return response()->json(['message' => 'Akun tidak terdaftar di toko ini.'], 422);
            }
            return $this->tokenResponse($request, $user);
        } finally {
            $db->restoreCentral();
        }
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(self::userPayload($request->user()));
    }

    /** Daftar outlet aktif yang boleh diakses user (sumber untuk seleksi outlet kasir). */
    public function outlets(Request $request): JsonResponse
    {
        $outlets = $request->user()->accessibleOutlets()->get(['id', 'name', 'code']);

        return response()->json(['data' => $outlets]);
    }

    protected static function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'outlets' => $user->accessibleOutlets()->get(['id', 'name', 'code'])->toArray(),
        ];
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    /** Daftar sesi/token aktif milik user (tanpa membeberkan token plaintext). */
    public function tokens(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->id;

        $tokens = $request->user()->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'abilities' => $t->abilities,
                'last_used_at' => $t->last_used_at,
                'created_at' => $t->created_at,
                'expires_at' => config('sanctum.expiration')
                    ? $t->created_at?->addMinutes((int) config('sanctum.expiration'))
                    : null,
                'is_current' => $t->id === $currentId,
            ]);

        return response()->json(['data' => $tokens]);
    }

    /** Cabut SEMUA token milik user (logout dari semua perangkat, termasuk saat ini). */
    public function revokeTokens(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Semua sesi telah dicabut. Silakan login ulang.']);
    }
}
