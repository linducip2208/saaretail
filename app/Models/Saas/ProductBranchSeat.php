<?php

namespace App\Models\Saas;

class ProductBranchSeat extends SaasModel
{
    protected $table = 'product_branch_seats';

    protected $fillable = [
        'tenant_id', 'product_slug', 'product_subscription_id', 'outlet_id', 'outlet_name',
        'outlet_code', 'status', 'is_included', 'unit_price', 'activated_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'is_included' => 'boolean',
            'unit_price' => 'integer',
            'activated_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function subscription()
    {
        return $this->belongsTo(ProductSubscription::class, 'product_subscription_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
