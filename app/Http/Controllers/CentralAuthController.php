<?php

namespace App\Http\Controllers;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\CentralAuthService;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Login global satu domain: email + password → identitas pusat →
 * pilih toko (bila >1) → sesi tenant + login guard web.
 */
class CentralAuthController extends Controller
{
    public function __construct(
        private CentralAuthService $central,
        private TenantDatabaseManager $db,
        private EntitlementService $entitlements,
    ) {}

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect('/app');
        }
        return view('auth.login', [
            'currentTenant' => \App\Support\Saas\TenantContext::get()?->slug,
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);
        $ip = $request->ip();
        $out = $this->central->authenticate($data['email'], $data['password'], $ip);

        if ($out['status'] === 'locked') {
            return back()->withErrors(['email' => 'Terlalu banyak percobaan gagal. Coba lagi dalam 5 menit.'])->withInput($request->only('email'));
        }
        if (in_array($out['status'], ['invalid', 'suspended'], true)) {
            // Instalasi tunggal legacy (tanpa database central / tanpa tenant):
            // coba kredensial langsung pada database default.
            if ($this->isSingleDbInstall()) {
                try {
                    if (Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'active' => true], $request->boolean('remember'))) {
                        $request->session()->regenerate();
                        return redirect()->intended('/app');
                    }
                } catch (\Throwable) {
                }
            }
            return back()->withErrors(['email' => 'Kredensial tidak valid.'])->withInput($request->only('email'));
        }

        /** @var GlobalUser $user */
        $user = $out['user'];
        Auth::guard('central')->login($user, $request->boolean('remember'));
        $request->session()->put('central.remember', $request->boolean('remember'));
        $request->session()->regenerate();

        if (! $user->hasVerifiedEmail()) {
            \App\Http\Controllers\CentralVerifyController::sendVerification($user);
            return redirect()->route('central.verification.notice');
        }
        if ($user->mfa_enabled) {
            $request->session()->put('central.mfa_id', $user->getKey());
            return redirect()->route('central.mfa.challenge');
        }
        // PRG: selalu redirect ke /lanjut agar refresh aman & URL jujur.
        return redirect()->route('tenant.continue');
    }

    /** Titik lanjut tunggal: pasca-login, pasca-MFA, pasca-verifikasi. */
    public function lanjut(Request $request)
    {
        $user = Auth::guard('central')->user();
        if (! $user || $user->isSuspended()) {
            Auth::guard('central')->logout();
            return redirect('/login');
        }
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('central.verification.notice');
        }
        if ($user->mfa_enabled && ! $request->session()->get('central.mfa_ok_at')) {
            $request->session()->put('central.mfa_id', $user->getKey());
            return redirect()->route('central.mfa.challenge');
        }
        return $this->continueAfterAuth($request, $user);
    }

    private function continueAfterAuth(Request $request, GlobalUser $user)
    {
        $memberships = $this->central->memberships($user->fresh());
        if ($memberships->isEmpty()) {
            return $this->enterLegacy($request, $user);
        }
        if ($memberships->count() === 1) {
            return $this->enterTenant($request, $memberships->first()->fresh()->tenant, $user);
        }
        return redirect()->route('tenant.pick');
    }

    /** Layar pemilih toko (GET): daftar keanggotaan aktif milik user. */
    public function showPicker(Request $request)
    {
        $user = Auth::guard('central')->user();
        if (! $user) {
            return redirect('/login');
        }
        $memberships = $this->central->memberships($user->fresh());
        if ($memberships->isEmpty()) {
            return $this->enterLegacy($request, $user);
        }
        if ($memberships->count() === 1) {
            return $this->enterTenant($request, $memberships->first()->fresh()->tenant, $user);
        }
        $request->session()->put('central.pending_pick', true);
        return view('auth.pick-tenant', [
            'memberships' => $memberships->load('tenant'),
            'user' => $user,
        ]);
    }

    private function isSingleDbInstall(): bool
    {
        try {
            return ! \App\Models\Saas\Tenant::query()->exists();
        } catch (\Throwable) {
            return true;
        }
    }

    public function pick(Request $request)
    {
        $user = Auth::guard('central')->user();
        if (! $user) {
            return redirect('/login');
        }
        $data = $request->validate(['tenant_id' => ['required', 'string', 'max:60']]);
        $membership = TenantMembership::where('global_user_id', $user->getKey())
            ->where('tenant_id', $data['tenant_id'])
            ->where('active', true)
            ->first();
        if (! $membership || ! $membership->tenant || $membership->tenant->status !== 'active') {
            $request->session()->forget('central.pending_pick');
            return back()->withErrors(['tenant' => 'Toko tidak tersedia untuk akun Anda.']);
        }
        $request->session()->forget('central.pending_pick');
        return $this->enterTenant($request, $membership->tenant, $user);
    }

    /**
     * Masuk ke tenant: validasi langganan + user operasional, login guard
     * web, sesi tenant, regenerasi sesi (anti-fixation).
     */
    private function enterTenant(Request $request, Tenant $tenant, GlobalUser $user)
    {
        $tenant = $tenant->fresh();
        if (! $tenant || $tenant->status !== 'active') {
            return back()->withErrors(['tenant' => 'Toko tidak aktif.']);
        }
        try {
            $subscriptionOk = $this->entitlements->subscriptionActive($tenant);
        } catch (\Throwable) {
            $subscriptionOk = false;
        }
        if (! $subscriptionOk) {
            return response()->view('auth.subscription-blocked', ['tenant' => $tenant], 402);
        }
        $this->db->useTenant($tenant);
        try {
            $tenantUser = \App\Models\User::where('email', $user->email)->where('active', true)->first();
            if (! $tenantUser) {
                return back()->withErrors(['email' => 'Akun Anda belum terdaftar di toko ini. Minta owner toko mengundang Anda.']);
            }
            Auth::login($tenantUser, (bool) $request->session()->get('central.remember', false));
        } finally {
            // Koneksi dikembalikan; middleware sesi akan switch ulang per request.
            $this->db->restoreCentral();
        }
        $request->session()->put('tenant_id', $tenant->getKey());
        $request->session()->regenerate();
        $this->central->audit($user->getKey(), 'auth.enter_tenant', "Masuk toko {$tenant->slug}.", $request->ip(), $tenant->getKey());
        app(\App\Services\Saas\LoginHistoryService::class)->record('central', $user->getKey(), $user->email, 'enter_tenant', true, $tenant->getKey(), $request);
        $this->central->syncDirectory($tenant, (string) $user->email);
        return redirect()->intended('/app')->withCookie(cookie('tenant_slug', $tenant->slug, 525600));
    }

    /**
     * Instalasi tunggal legacy (tanpa tenant): akun operasional di database
     * default + cerminkan identitas pusat agar login berikutnya terpadu.
     * Di instalasi SaaS (ada tenant), tanpa membership = tolak eksplisit.
     */
    private function enterLegacy(Request $request, GlobalUser $user)
    {
        if (! $this->isSingleDbInstall()) {
            Auth::guard('central')->logout();
            return back()->withErrors(['email' => 'Akun ini belum tergabung ke toko mana pun. Minta undangan dari owner toko.'])->withInput($request->only('email'));
        }
        try {
            $tenantUser = \App\Models\User::where('email', $user->email)->where('active', true)->first();
        } catch (\Throwable) {
            $tenantUser = null;
        }
        if (! $tenantUser) {
            Auth::guard('central')->logout();
            return back()->withErrors(['email' => 'Akun Anda belum terdaftar di instalasi ini.'])->withInput($request->only('email'));
        }
        Auth::login($tenantUser, (bool) $request->session()->get('central.remember', false));
        $request->session()->regenerate();
        return redirect()->intended('/app');
    }

    public function logout(Request $request)
    {
        $centralId = Auth::guard('central')->id();
        $centralEmail = Auth::guard('central')->user()?->email;
        $tenantId = $request->session()->get('tenant_id');
        $this->central->audit($centralId, 'auth.logout', 'Keluar.', $request->ip(), $tenantId);
        app(\App\Services\Saas\LoginHistoryService::class)->record('central', $centralId, $centralEmail, 'logout', true, $tenantId, $request);
        Auth::logout();
        Auth::guard('central')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->withoutCookie('tenant_slug');
    }
}
