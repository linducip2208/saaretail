<?php

namespace App\Models\Saas;



class FeatureEntitlement extends SaasModel
{
    protected $fillable = ['plan_id', 'feature_key', 'limit_value', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
