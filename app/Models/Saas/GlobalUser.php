<?php

namespace App\Models\Saas;

use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Identitas pusat: satu manusia = satu baris.
 * Koneksi mengikuti SaasModel (central di produksi, default saat testing).
 */
class GlobalUser extends Authenticatable implements MustVerifyEmailContract, CanResetPasswordContract
{
    use MustVerifyEmailTrait;
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'active', 'suspended_at',
        'email_verified_at', 'mfa_secret', 'mfa_enabled', 'mfa_recovery_codes',
        'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'mfa_enabled' => 'boolean',
            'suspended_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getConnectionName()
    {
        return 'central';
    }

    public function memberships()
    {
        return $this->hasMany(TenantMembership::class, 'global_user_id');
    }

    public function isSuspended(): bool
    {
        return ! $this->active || $this->suspended_at !== null;
    }

    /** Kode pemulihan MFA (hash) yang tersimpan. */
    public function recoveryCodes(): array
    {
        $raw = $this->mfa_recovery_codes;
        if (! $raw) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
