<?php

namespace App\Notifications;

use App\Services\BrandService;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email reset password dengan identitas brand aktif
 * (bukan nama aplikasi bawaan).
 */
class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail(mixed $notifiable): MailMessage
    {
        $brand = BrandService::name();
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject("Reset password akun {$brand} Anda")
            ->greeting("Halo!")
            ->line("Anda menerima email ini karena ada permintaan reset password untuk akun {$brand} Anda.")
            ->action('Reset Password', $url)
            ->line('Tautan berlaku ' . config('auth.passwords.users.expire', 60) . ' menit. Abaikan email ini bila Anda tidak memintanya.');
    }
}
