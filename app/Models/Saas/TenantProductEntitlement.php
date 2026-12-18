<?php

namespace App\Models\Saas;

class TenantProductEntitlement extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'product_id', 'status', 'source', 'activated_at', 'expires_at', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function isEnabled(): bool
    {
        if ($this->status !== 'enabled') {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
