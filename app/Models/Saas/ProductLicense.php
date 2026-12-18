<?php

namespace App\Models\Saas;

class ProductLicense extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'product_id', 'license_key', 'status', 'device_limit',
        'activated_at', 'expires_at', 'revoked_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'metadata' => 'array',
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

    public function devices()
    {
        return $this->hasMany(LicenseDevice::class);
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
