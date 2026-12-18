<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Services\Saas\LoginHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    private const LOCKOUT_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 300;

    private function lockKey(string $email, ?string $ip): string
    {
        return 'saas-login-fail:'.strtolower($email).':'.($ip ?: '-');
    }

    public function loginForm()
    {
        if (Auth::guard('saas')->check()) {
            return redirect('/saas');
        }

        return view('saas.login');
    }

    public function login(Request $request, LoginHistoryService $history)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $email = strtolower(trim($data['email']));
        $key = $this->lockKey($email, $request->ip());
        if ((int) cache()->get($key, 0) >= self::LOCKOUT_ATTEMPTS) {
            return back()->withErrors(['email' => 'Terlalu banyak percobaan gagal. Coba lagi dalam 5 menit.'])->withInput();
        }
        if (! Auth::guard('saas')->attempt($data, $request->boolean('remember'))) {
            cache()->add($key, 0, now()->addSeconds(self::LOCKOUT_SECONDS));
            cache()->increment($key);
            $history->record('saas', null, $email, 'login_failed', false, null, $request);
            return back()->withErrors(['email' => 'Email atau password salah.'])->withInput();
        }
        $user = Auth::guard('saas')->user();
        if (! $user->active) {
            Auth::guard('saas')->logout();
            $history->record('saas', $user->getKey(), $email, 'login_blocked', false, null, $request);
            return back()->withErrors(['email' => 'Akun belum aktif.'])->withInput();
        }
        if ($user->mfa_enabled) {
            Auth::guard('saas')->logout();
            $request->session()->put('saas.mfa_id', $user->getKey());
            $request->session()->put('saas.mfa_remember', $request->boolean('remember'));
            return redirect()->route('saas.mfa.challenge');
        }
        cache()->forget($key);
        $request->session()->regenerate();
        $request->session()->put('saas.mfa_ok_at', now()->toDateTimeString());
        $history->record('saas', $user->getKey(), $email, 'login', true, null, $request);

        return redirect()->intended('/saas');
    }

    public function logout(Request $request, LoginHistoryService $history)
    {
        $user = Auth::guard('saas')->user();
        if ($user) {
            $history->record('saas', $user->getKey(), $user->email, 'logout', true, null, $request);
        }
        Auth::guard('saas')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to('/saas/masuk');
    }
}
