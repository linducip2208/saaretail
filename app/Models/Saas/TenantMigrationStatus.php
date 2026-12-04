<?php

namespace App\Models\Saas;



class TenantMigrationStatus extends SaasModel
{
    protected $fillable = ['tenant_id', 'migration', 'batch', 'status', 'last_error', 'ran_at'];

    protected function casts(): array
    {
        return ['ran_at' => 'datetime'];
    }
}
