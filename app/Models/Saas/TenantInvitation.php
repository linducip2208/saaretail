<?php

namespace App\Models\Saas;

class TenantInvitation extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'email', 'role', 'token_hash', 'invited_by', 'expires_at', 'accepted_at',
        'outlet_ids', 'product_scopes',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'outlet_ids' => 'array',
            'product_scopes' => 'array',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }
}
