<?php

namespace App\Http\Controllers;

use App\Models\Saas\GlobalUser;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * TOTP MFA identitas pusat: challenge saat login + kelola perangkat.
 */
class CentralMfaController extends Controller
{
    public function challenge()
    {
        if (! session('central.mfa_id')) {
            return redirect('/login');
        }
        return view('auth.mfa-challenge');
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:32']);
        $user = GlobalUser::find(session('central.mfa_id'));
        if (! $user || ! $user->mfa_enabled || ! $user->mfa_secret) {
            session()->forget('central.mfa_id');
            return redirect('/login');
        }
        $code = preg_replace('/\s+/', '', $data['code']);
        if (Totp::verify($user->mfa_secret, $code)) {
            return $this->passed($request, $user);
        }
        // Kode pemulihan sekali pakai.
        foreach ($user->recoveryCodes() as $i => $hash) {
            if (Hash::check($code, $hash)) {
                $codes = $user->recoveryCodes();
                unset($codes[$i]);
                $user->forceFill(['mfa_recovery_codes' => json_encode(array_values($codes))])->save();
                app(\App\Services\Saas\CentralAuthService::class)
                    ->audit($user->getKey(), 'auth.mfa_recovery', 'Login memakai kode pemulihan.', $request->ip());
                return $this->passed($request, $user);
            }
        }
        app(\App\Services\Saas\CentralAuthService::class)
            ->audit($user->getKey(), 'auth.mfa_failed', 'Kode MFA salah.', $request->ip());
        return back()->withErrors(['code' => 'Kode verifikasi salah.']);
    }

    private function passed(Request $request, GlobalUser $user)
    {
        session()->forget('central.mfa_id');
        $request->session()->put('central.mfa_ok_at', now()->toDateTimeString());
        return redirect('/lanjut');
    }

    public function manage(Request $request)
    {
        $user = Auth::guard('central')->user();
        $secret = $request->session()->get('central.mfa_enroll');
        if (! $secret && ! $user->mfa_enabled) {
            $secret = Totp::generateSecret();
            $request->session()->put('central.mfa_enroll', $secret);
        }
        return view('auth.mfa-manage', [
            'user' => $user,
            'secret' => $secret,
            'otpauth' => $secret ? Totp::provisioningUri($secret, (string) $user->email) : null,
            'remaining' => count($user->recoveryCodes()),
        ]);
    }

    public function enable(Request $request)
    {
        $user = Auth::guard('central')->user();
        $secret = (string) $request->session()->get('central.mfa_enroll', '');
        $data = $request->validate(['code' => 'required|string|max:32']);
        if ($secret === '' || ! Totp::verify($secret, preg_replace('/\s+/', '', $data['code']))) {
            return back()->withErrors(['code' => 'Kode dari aplikasi authenticator tidak cocok. Coba lagi.']);
        }
        $plain = [];
        for ($i = 0; $i < 8; $i++) {
            $plain[] = Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4));
        }
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_recovery_codes' => json_encode(array_map(fn ($c) => Hash::make($c), $plain)),
        ])->save();
        $request->session()->forget('central.mfa_enroll');
        $request->session()->put('central.mfa_ok_at', now()->toDateTimeString());
        app(\App\Services\Saas\CentralAuthService::class)
            ->audit($user->getKey(), 'auth.mfa_enabled', 'MFA diaktifkan.', $request->ip());
        return view('auth.mfa-manage', [
            'user' => $user->fresh(),
            'secret' => null,
            'otpauth' => null,
            'remaining' => 8,
            'plainCodes' => $plain,
        ])->with('status', 'MFA aktif. Simpan kode pemulihan di tempat aman.');
    }

    public function disable(Request $request)
    {
        $user = Auth::guard('central')->user();
        $data = $request->validate(['password' => 'required|string']);
        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password salah.']);
        }
        $user->forceFill(['mfa_enabled' => false, 'mfa_secret' => null, 'mfa_recovery_codes' => null])->save();
        $request->session()->forget('central.mfa_ok_at');
        app(\App\Services\Saas\CentralAuthService::class)
            ->audit($user->getKey(), 'auth.mfa_disabled', 'MFA dinonaktifkan.', $request->ip());
        return back()->with('status', 'MFA dinonaktifkan.');
    }

    /** Cabut SEMUA token API milik semua tenant user yang terhubung. */
    public function logoutOthers(Request $request)
    {
        $user = Auth::guard('central')->user();
        $count = 0;
        foreach (\App\Models\Saas\TenantMembership::where('global_user_id', $user->getKey())->where('active', true)->with('tenant')->get() as $membership) {
            $tenant = $membership->tenant;
            if (! $tenant || $tenant->status !== 'active') {
                continue;
            }
            try {
                app(\App\Services\Saas\TenantDatabaseManager::class)->useTenant($tenant);
                $count += (int) \App\Models\User::where('email', $user->email)->first()?->tokens()->delete();
            } catch (\Throwable) {
            } finally {
                app(\App\Services\Saas\TenantDatabaseManager::class)->restoreCentral();
            }
        }
        app(\App\Services\Saas\CentralAuthService::class)->audit($user->getKey(), 'auth.tokens_revoked', "Mencabut {$count} token API di semua perangkat.", $request->ip());
        return back()->with('status', "Berhasil keluar dari semua perangkat ({$count} token dicabut).");
    }
}
