<?php

namespace App\Models\Saas;

class ProductPlan extends SaasModel
{
    protected $table = 'product_plans';

    protected $fillable = [
        'product_slug', 'slug', 'name', 'description', 'price_monthly', 'price_quarterly', 'price_yearly',
        'extra_outlet_price_monthly', 'extra_outlet_price_quarterly', 'extra_outlet_price_yearly',
        'included_outlets', 'max_users_per_outlet', 'max_devices_per_outlet',
        'max_transactions_monthly', 'max_storage_mb', 'api_quota_monthly',
        'overage_transaction_price', 'max_overage_amount', 'soft_limit_percent',
        'trial_days', 'grace_days', 'features', 'active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'active' => 'boolean',
            'included_outlets' => 'integer',
            'max_users_per_outlet' => 'integer',
            'max_devices_per_outlet' => 'integer',
            'max_transactions_monthly' => 'integer',
            'max_storage_mb' => 'integer',
            'api_quota_monthly' => 'integer',
            'overage_transaction_price' => 'integer',
            'max_overage_amount' => 'integer',
            'soft_limit_percent' => 'integer',
            'trial_days' => 'integer',
            'grace_days' => 'integer',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_slug', 'slug');
    }

    public function subscriptions()
    {
        return $this->hasMany(ProductSubscription::class, 'product_plan_id');
    }
}
