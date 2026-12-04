<?php

namespace App\Models\Saas;



class TenantStatus extends SaasModel
{
    protected $fillable = ['tenant_id', 'status', 'reason', 'changed_by_saas_user_id'];
}
