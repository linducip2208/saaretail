<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\LoginHistory;
use App\Models\Saas\SaasUser;
use App\Services\Saas\LoginHistoryService;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * MFA TOTP untuk akun Admin Platform (`saas_users`) + riwayat login.
 */
class MfaController extends Controller
{
    public function challenge()
    {
        if (! session('saas.mfa_id')) {
            return redirect()->route('saas.login');
        }

        return view('saas.mfa-challenge');
    }

    public function verify(Request $request, LoginHistoryService $history)
    {
        $data = $request->validate(['code' => 'required|string|max:32']);
        $user = SaasUser::find(session('saas.mfa_id'));
        if (! $user || ! $user->mfa_enabled || ! $user->mfa_secret || ! $user->active) {
            session()->forget('saas.mfa_id');
            return redirect()->route('saas.login');
        }
        $code = preg_replace('/\s+/', '', $data['code']);
        $ok = Totp::verify($user->mfa_secret, $code);
        if (! $ok) {
            foreach ($user->recoveryCodes() as $i => $hash) {
                if (Hash::check($code, $hash)) {
                    $codes = $user->recoveryCodes();
                    unset($codes[$i]);
                    $user->forceFill(['mfa_recovery_codes' => json_encode(array_values($codes))])->save();
                    $ok = true;
                    break;
                }
            }
        }
        if (! $ok) {
            $history->record('saas', $user->getKey(), $user->email, 'mfa_failed', false, null, $request);
            return back()->withErrors(['code' => 'Kode verifikasi salah.']);
        }
        $remember = (bool) session('saas.mfa_remember', false);
        session()->forget(['saas.mfa_id', 'saas.mfa_remember']);
        Auth::guard('saas')->login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('saas.mfa_ok_at', now()->toDateTimeString());
        $history->record('saas', $user->getKey(), $user->email, 'login_mfa', true, null, $request);

        return redirect()->intended('/saas');
    }

    public function manage(Request $request)
    {
        $user = Auth::guard('saas')->user();
        $secret = $request->session()->get('saas.mfa_enroll');
        if (! $secret && ! $user->mfa_enabled) {
            $secret = Totp::generateSecret();
            $request->session()->put('saas.mfa_enroll', $secret);
        }

        return view('saas.security', [
            'user' => $user,
            'secret' => $secret,
            'otpauth' => $secret ? Totp::provisioningUri($secret, (string) $user->email) : null,
            'remaining' => count($user->recoveryCodes()),
            'histories' => LoginHistory::where('user_type', 'saas')->where('user_id', $user->getKey())->latest('id')->limit(20)->get(),
        ]);
    }

    public function enable(Request $request)
    {
        $user = Auth::guard('saas')->user();
        $secret = (string) $request->session()->get('saas.mfa_enroll', '');
        $data = $request->validate(['code' => 'required|string|max:32']);
        if ($secret === '' || ! Totp::verify($secret, preg_replace('/\s+/', '', $data['code']))) {
            return back()->withErrors(['code' => 'Kode dari aplikasi authenticator tidak cocok.']);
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
        $request->session()->forget('saas.mfa_enroll');
        $request->session()->put('saas.mfa_ok_at', now()->toDateTimeString());

        return view('saas.security', [
            'user' => $user->fresh(),
            'secret' => null,
            'otpauth' => null,
            'remaining' => 8,
            'plainCodes' => $plain,
            'histories' => LoginHistory::where('user_type', 'saas')->where('user_id', $user->getKey())->latest('id')->limit(20)->get(),
        ])->with('status', 'MFA admin aktif. Simpan kode pemulihan di tempat aman.');
    }

    public function disable(Request $request)
    {
        $user = Auth::guard('saas')->user();
        $data = $request->validate(['password' => 'required|string']);
        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password salah.']);
        }
        $user->forceFill(['mfa_enabled' => false, 'mfa_secret' => null, 'mfa_recovery_codes' => null])->save();

        return back()->with('status', 'MFA admin dinonaktifkan.');
    }
}
