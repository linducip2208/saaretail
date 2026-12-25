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

    /**
     * Lisensi habis tetapi masih dalam masa tenggang (grace period) —
     * berguna untuk client offline yang belum sempat menghubungi server.
     */
    public function isWithinGrace(): bool
    {
        if ($this->status !== 'active' || $this->revoked_at !== null || ! $this->expires_at) {
            return false;
        }
        $graceDays = max(0, (int) config('saas.license_grace_days', 7));
        if ($graceDays === 0 || ! $this->expires_at->isPast()) {
            return false;
        }

        return $this->expires_at->copy()->addDays($graceDays)->isFuture();
    }

    public function isUsableOrInGrace(): bool
    {
        return $this->isUsable() || $this->isWithinGrace();
    }

    public function graceUntil(): ?\Illuminate\Support\Carbon
    {
        if (! $this->isWithinGrace() || ! $this->expires_at) {
            return null;
        }

        return $this->expires_at->copy()->addDays(max(0, (int) config('saas.license_grace_days', 7)));
    }
}
