<?php

namespace App\Models\Saas;



class TenantDatabaseConnection extends SaasModel
{
    protected $fillable = ['tenant_id', 'database_server_id', 'database_name', 'username', 'rotated_at'];

    protected function casts(): array
    {
        return ['rotated_at' => 'datetime'];
    }
}
