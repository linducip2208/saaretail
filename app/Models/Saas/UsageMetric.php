<?php

namespace App\Models\Saas;



class UsageMetric extends SaasModel
{
    protected $fillable = ['tenant_id', 'metric_key', 'value', 'period'];

    protected function casts(): array
    {
        return ['period' => 'date'];
    }
}
