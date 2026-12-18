<?php

namespace App\Models\Saas;

class ProductVersion extends SaasModel
{
    protected $table = 'saas_product_versions';
    protected $fillable = [
        'product_id', 'version', 'min_core_version', 'max_core_version',
        'release_channel', 'status', 'released_at', 'notes', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
