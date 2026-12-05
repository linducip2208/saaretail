<?php

namespace App\Models\Saas;

class TenantUserIndex extends SaasModel
{
    protected $table = 'tenant_user_index';

    protected $fillable = ['tenant_id', 'email', 'name', 'role', 'active', 'last_seen_at'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'last_seen_at' => 'datetime'];
    }
}
