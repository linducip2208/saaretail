<?php

namespace App\Models\Saas;



class SaasAuditLog extends SaasModel
{
    protected $fillable = ['tenant_id', 'saas_user_id', 'global_user_id', 'action', 'detail', 'ip'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
