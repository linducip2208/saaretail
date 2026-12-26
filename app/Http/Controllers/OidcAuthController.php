<?php

namespace App\Http\Controllers;

use App\Services\Saas\CentralAuthService;
use App\Services\Saas\LoginHistoryService;
use App\Services\Saas\OidcService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Endpoint SSO OIDC: /auth/oidc (mulai) dan /auth/oidc/callback.
 * Validasi state via session, tukar code server-side, lalu login ke guard
 * central (alur lanjut/MFA/pilih toko tetap memakai CentralAuthController).
 */
class OidcAuthController extends Controller
{
    public function redirect(Request $request, OidcService $oidc)
    {
        abort_unless($oidc->enabled(), 404);
        if (Auth::guard('central')->check()) {
            return redirect()->route('tenant.continue');
        }
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $request->session()->put('oidc.state', $state);
        $request->session()->put('oidc.nonce', $nonce);
        try {
            return redirect()->away($oidc->authorizationUrl($state, $nonce));
        } catch (\Throwable $e) {
            Log::warning('OIDC redirect gagal: '.$e->getMessage());

            return redirect()->route('login')->withErrors(['email' => 'SSO belum dapat dihubungi. Coba lagi nanti.']);
        }
    }

    public function callback(Request $request, OidcService $oidc, CentralAuthService $central)
    {
        abort_unless($oidc->enabled(), 404);
        $expectedState = (string) $request->session()->pull('oidc.state', '');
        $request->session()->forget('oidc.nonce');
        $state = (string) $request->query('state', '');
        if ($expectedState === '' || $state === '' || ! hash_equals($expectedState, $state)) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi SSO tidak valid atau kedaluwarsa. Silakan ulangi.']);
        }
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors(['email' => 'Penyedia SSO menolak login: '.substr((string) $request->query('error'), 0, 120)]);
        }
        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('login')->withErrors(['email' => 'Kode otorisasi SSO tidak ditemukan.']);
        }
        try {
            $tokens = $oidc->exchangeCode($code);
            $profile = $oidc->userInfo($tokens);
            $user = $oidc->resolveUser($profile);
        } catch (\Throwable $e) {
            Log::warning('OIDC callback gagal: '.$e->getMessage());

            return redirect()->route('login')->withErrors(['email' => 'Login SSO gagal. Hubungi administrator.']);
        }
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Akun SSO '.$profile['email'].' belum terdaftar. Minta administrator mengaktifkan atau aktifkan auto-provision.']);
        }
        if (method_exists($user, 'isSuspended') && $user->isSuspended()) {
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.']);
        }
        $central->clearFailures($user->email, $request->ip());
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Auth::guard('central')->login($user, true);
        $request->session()->put('central.remember', true);
        $request->session()->regenerate();
        $central->audit($user->getKey(), 'auth.login', 'Login sukses via oidc.', $request->ip());
        app(LoginHistoryService::class)->record('central', $user->getKey(), $user->email, 'login', true, null, $request);

        return redirect()->route('tenant.continue');
    }
}
