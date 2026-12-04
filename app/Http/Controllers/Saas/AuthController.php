<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('saas.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('saas')->attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->withInput();
        }
        $user = Auth::guard('saas')->user();
        if (! $user->active) {
            Auth::guard('saas')->logout();
            return back()->withErrors(['email' => 'Akun belum aktif. Verifikasi email terlebih dahulu.'])->withInput();
        }
        $request->session()->regenerate();
        return redirect()->intended('/saas');
    }

    public function logout(Request $request)
    {
        Auth::guard('saas')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->to('/saas/masuk');
    }
}
