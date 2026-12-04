<?php

namespace App\Models\Saas;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class SaasUser extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'saas_role_id', 'active', 'email_verified_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean', 'email_verified_at' => 'datetime'];
    }

    public function getConnectionName()
    {
        if (app()->runningUnitTests()) {
            return null;
        }
        $driver = config('database.connections.central.database');
        if ($driver === ':memory:' || config('database.default') === 'sqlite') {
            return null;
        }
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
