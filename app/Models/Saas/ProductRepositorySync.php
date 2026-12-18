<?php

namespace App\Models\Saas;

class ProductRepositorySync extends SaasModel
{
    protected $fillable = [
        'product_id', 'synced_by_saas_user_id', 'status', 'default_branch', 'commit_sha',
        'commit_message', 'commit_at', 'latest_release', 'error', 'meta',
    ];

    protected function casts(): array
    {
        return ['commit_at' => 'datetime', 'meta' => 'array'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
