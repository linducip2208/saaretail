<?php

namespace App\Models\Saas;

class ProductTenantProvisioningLog extends SaasModel
{
    protected $fillable = ['provisioning_job_id', 'step', 'status', 'detail'];
}
