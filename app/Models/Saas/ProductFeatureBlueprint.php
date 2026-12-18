<?php

namespace App\Models\Saas;

class ProductFeatureBlueprint extends SaasModel
{
    protected $fillable = [
        'product_id', 'module_key', 'module_name', 'feature_key', 'feature_name',
        'description', 'priority', 'status', 'evidence', 'sort_order',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
