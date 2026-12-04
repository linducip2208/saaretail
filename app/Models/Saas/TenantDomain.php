<?php

namespace App\Models\Saas;



class TenantDomain extends SaasModel
{
    protected $fillable = ['tenant_id', 'domain', 'is_primary', 'verified'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'verified' => 'boolean'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
