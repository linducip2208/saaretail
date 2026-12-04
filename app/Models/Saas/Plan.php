<?php

namespace App\Models\Saas;



class Plan extends SaasModel
{
    protected $fillable = [
        'slug', 'name', 'description', 'price_monthly', 'price_yearly',
        'trial_days', 'max_outlets', 'max_users', 'max_storage_mb',
        'max_transactions_monthly', 'active',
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
