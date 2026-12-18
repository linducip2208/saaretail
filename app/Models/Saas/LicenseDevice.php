<?php

namespace App\Models\Saas;

class LicenseDevice extends SaasModel
{
    protected $fillable = [
        'product_license_id', 'device_id', 'device_name', 'platform', 'last_seen_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function license()
    {
        return $this->belongsTo(ProductLicense::class, 'product_license_id');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }
}
