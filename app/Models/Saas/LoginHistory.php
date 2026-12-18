<?php

namespace App\Models\Saas;

class LoginHistory extends SaasModel
{
    public $timestamps = false;

    protected $fillable = [
        'user_type', 'user_id', 'tenant_id', 'email', 'ip', 'user_agent', 'device', 'event', 'success', 'created_at',
    ];

    protected function casts(): array
    {
        return ['success' => 'boolean', 'created_at' => 'datetime'];
    }
}
