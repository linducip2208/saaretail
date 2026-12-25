<?php

namespace App\Models\Saas;

class CompanyApiKey extends SaasModel
{
    protected $fillable = ['tenant_id', 'name', 'key_prefix', 'key_hash', 'abilities', 'rate_limit_per_minute', 'last_used_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['abilities' => 'array', 'rate_limit_per_minute' => 'integer', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
