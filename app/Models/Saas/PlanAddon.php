<?php

namespace App\Models\Saas;

class PlanAddon extends SaasModel
{
    protected $fillable = [
        'plan_id', 'code', 'product_slug', 'name', 'description', 'feature_key', 'limit_value',
        'price_monthly', 'price_quarterly', 'price_yearly', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function tenantAddons()
    {
        return $this->hasMany(TenantAddon::class, 'addon_id');
    }
}
