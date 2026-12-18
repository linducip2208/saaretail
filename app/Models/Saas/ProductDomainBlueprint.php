<?php

namespace App\Models\Saas;

class ProductDomainBlueprint extends SaasModel
{
    protected $fillable = [
        'product_id', 'tagline', 'summary', 'core_entities', 'workflows',
        'accounting_areas', 'event_contracts', 'integration_notes', 'readiness_note',
    ];

    protected function casts(): array
    {
        return [
            'core_entities' => 'array',
            'workflows' => 'array',
            'accounting_areas' => 'array',
            'event_contracts' => 'array',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function features()
    {
        return $this->hasMany(ProductFeatureBlueprint::class, 'product_id', 'product_id')->orderBy('sort_order')->orderBy('id');
    }
}
