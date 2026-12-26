<?php

namespace App\Models\Saas;

class SaasPushToken extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'product_slug', 'contact_type', 'contact_value',
        'token', 'p256dh', 'auth', 'platform', 'active', 'last_used_at',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'last_used_at' => 'datetime'];
    }
}
