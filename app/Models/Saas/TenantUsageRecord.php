<?php

namespace App\Models\Saas;

class TenantUsageRecord extends SaasModel
{
    protected $table = 'tenant_usage_records';

    protected $fillable = ['tenant_id', 'product_slug', 'outlet_id', 'metric_key', 'value', 'period'];

    protected function casts(): array
    {
        return ['period' => 'date', 'value' => 'integer'];
    }
}
