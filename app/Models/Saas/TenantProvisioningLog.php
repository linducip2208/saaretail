<?php

namespace App\Models\Saas;



class TenantProvisioningLog extends SaasModel
{
    protected $fillable = ['provisioning_job_id', 'step', 'status', 'detail'];

    public function job()
    {
        return $this->belongsTo(TenantProvisioningJob::class, 'provisioning_job_id');
    }
}
