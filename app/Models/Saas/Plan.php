<?php

namespace App\Models\Saas;



class Plan extends SaasModel
{
    protected $fillable = [
        'slug', 'name', 'description', 'price_monthly', 'price_yearly', 'price_quarterly',
        'trial_days', 'grace_days', 'max_outlets', 'max_users', 'max_products', 'max_storage_mb',
        'max_transactions_monthly', 'api_quota_monthly', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function entitlements()
    {
        return $this->hasMany(FeatureEntitlement::class, 'plan_id');
    }
}
