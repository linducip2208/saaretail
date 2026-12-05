<?php

namespace App\Http\Controllers;

use App\Models\Saas\GlobalUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Verifikasi email identitas pusat (link bertanda tangan, 24 jam).
 */
class CentralVerifyController extends Controller
{
    public function notice()
    {
        $user = Auth::guard('central')->user();
        if (! $user) {
            return redirect('/login');
        }
        if ($user->hasVerifiedEmail()) {
            return redirect('/lanjut');
        }
        return view('auth.verify-email');
    }

    public function resend(Request $request)
    {
        $user = Auth::guard('central')->user();
        if (! $user) {
            return redirect('/login');
        }
        if (! $user->hasVerifiedEmail()) {
            $this->sendVerification($user);
        }
        return back()->with('status', 'Tautan verifikasi dikirim ulang ke email Anda.');
    }

    public function verify(Request $request, string $id)
    {
        $user = GlobalUser::find($id);
        if (! $user || sha1((string) $user->email) !== (string) $request->route('hash')) {
            abort(403);
        }
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
            app(\App\Services\Saas\CentralAuthService::class)
                ->audit($user->getKey(), 'auth.verified', 'Email terverifikasi.', $request->ip());
        }
        if (! Auth::guard('central')->check()) {
            Auth::guard('central')->login($user);
        }
        return redirect('/lanjut')->with('status', 'Email terverifikasi. Selamat datang!');
    }

    public static function sendVerification(GlobalUser $user): void
    {
        $url = URL::temporarySignedRoute(
            'central.verification.verify',
            now()->addHours(24),
            ['id' => $user->getKey(), 'hash' => sha1((string) $user->email)]
        );
        try {
            Mail::raw(
                "Halo {$user->name},\n\nVerifikasi email akun SaaS POS Retail Anda dengan membuka tautan berikut (berlaku 24 jam):\n{$url}\n\nAbaikan email ini bila Anda tidak merasa mendaftar.",
                fn ($m) => $m->to($user->email)->subject('Verifikasi email SaaS POS Retail')
            );
        } catch (\Throwable) {
        }
    }
}
