<?php

namespace App\Models\Saas;

class TenantAddon extends SaasModel
{
    protected $fillable = ['tenant_id', 'addon_id', 'status', 'price', 'activated_at', 'expires_at'];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function addon()
    {
        return $this->belongsTo(PlanAddon::class, 'addon_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
