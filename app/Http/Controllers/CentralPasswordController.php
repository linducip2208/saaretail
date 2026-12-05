<?php

namespace App\Http\Controllers;

use App\Models\Saas\GlobalUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Lupa password identitas pusat (broker global_users, tabel terpisah).
 * Respons selalu generik agar tidak membocorkan daftar email.
 */
class CentralPasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.central-forgot');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::broker('global_users')->sendResetLink(
            $request->only('email'),
            function ($user, $token) {
                $url = route('central.password.reset', ['token' => $token]).'?email='.urlencode($user->email);
                try {
                    Mail::raw(
                        "Halo {$user->name},\n\nAtur ulang password akun SaaS POS Retail Anda lewat tautan berikut (berlaku 60 menit):\n{$url}\n\nAbaikan email ini bila Anda tidak meminta reset.",
                        fn ($m) => $m->to($user->email)->subject('Reset password SaaS POS Retail')
                    );
                } catch (\Throwable) {
                }
            }
        );
        return back()->with('status', 'Bila email terdaftar, tautan reset telah dikirim.');
    }

    public function resetForm(string $token)
    {
        return view('auth.central-reset', ['token' => $token, 'email' => request('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $status = Password::broker('global_users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (GlobalUser $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan tidak valid atau kedaluwarsa. Minta tautan baru.']);
        }
        $user = GlobalUser::where('email', strtolower($request->input('email')))->first();
        if ($user) {
            app(\App\Services\Saas\CentralAuthService::class)
                ->audit($user->getKey(), 'auth.password_reset', 'Password di-reset via email.', $request->ip());
        }
        return redirect('/login')->with('status', 'Password berhasil diubah. Silakan masuk.');
    }
}
