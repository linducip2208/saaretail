<?php

namespace App\Models\Saas;



class TenantProvisioningJob extends SaasModel
{
    protected $fillable = ['tenant_id', 'status', 'attempts', 'last_error', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function logs()
    {
        return $this->hasMany(TenantProvisioningLog::class, 'provisioning_job_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
