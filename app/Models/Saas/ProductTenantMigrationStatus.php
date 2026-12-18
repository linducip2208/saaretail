<?php

namespace App\Models\Saas;

class ProductTenantMigrationStatus extends SaasModel
{
    protected $fillable = ['product_tenant_id', 'migration', 'batch', 'status', 'last_error', 'ran_at'];

    protected function casts(): array
    {
        return ['ran_at' => 'datetime'];
    }
}
