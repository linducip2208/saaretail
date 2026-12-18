<?php

namespace App\Models\Saas;

class ProductTenantProvisioningJob extends SaasModel
{
    protected $fillable = ['product_tenant_id', 'status', 'attempts', 'last_error', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function logs()
    {
        return $this->hasMany(ProductTenantProvisioningLog::class, 'provisioning_job_id')->orderBy('id');
    }

    public function productTenant()
    {
        return $this->belongsTo(ProductTenant::class, 'product_tenant_id');
    }
}
