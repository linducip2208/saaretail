<?php

namespace App\Models\Saas;



class TenantDatabaseServer extends SaasModel
{
    protected $fillable = ['name', 'host', 'port', 'is_default', 'active', 'capacity', 'notes'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'active' => 'boolean'];
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'database_server_id');
    }
}
