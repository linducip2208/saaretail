<?php

namespace App\Models\Saas;

class ProductReadinessSnapshot extends SaasModel
{
    protected $fillable = [
        'product_id', 'platform_score', 'implementation_score', 'coverage_total',
        'coverage_ready', 'evidence_verified', 'checklist', 'generated_by_saas_user_id',
    ];

    protected function casts(): array
    {
        return ['checklist' => 'array'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
