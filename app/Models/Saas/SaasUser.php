<?php

namespace App\Models\Saas;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class SaasUser extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'saas_role_id', 'active', 'email_verified_at',
        'mfa_secret', 'mfa_enabled', 'mfa_recovery_codes',
    ];

    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'active' => 'boolean', 'email_verified_at' => 'datetime',
            'mfa_enabled' => 'boolean',
        ];
    }

    /** Permission efektif role (superadmin = semua). */
    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }
        $role = $this->role;
        if (! $role) {
            return false;
        }
        $wanted = [$permission];
        $implied = [
            'products.view' => ['products.manage', 'products.audit'],
            'products.audit' => ['products.manage'],
        ];
        if (isset($implied[$permission])) {
            $wanted = array_merge($wanted, $implied[$permission]);
        }
        $wanted[] = '*';

        return $role->permissions()->whereIn('permission', array_unique($wanted))->exists();
    }

    public function recoveryCodes(): array
    {
        $decoded = json_decode((string) $this->mfa_recovery_codes, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function getConnectionName()
    {
        return 'central';
    }

    public function role()
    {
        return $this->belongsTo(SaasRole::class, 'saas_role_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->role?->slug === 'superadmin';
    }
}
