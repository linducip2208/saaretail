<?php

namespace App\Models\Saas;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ProductTenant extends SaasModel
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'tenant_id', 'product_id', 'slug', 'name', 'database_server_id', 'database_name',
        'database_username_enc', 'database_password_enc', 'status', 'health_status',
        'last_health_check_at', 'last_error', 'api_base_url', 'app_url', 'metadata',
        'provisioned_at', 'suspended_at',
    ];

    protected function casts(): array
    {
        return [
            'last_health_check_at' => 'datetime',
            'provisioned_at' => 'datetime',
            'suspended_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function databaseServer()
    {
        return $this->belongsTo(TenantDatabaseServer::class, 'database_server_id');
    }

    public function provisioningJobs()
    {
        return $this->hasMany(ProductTenantProvisioningJob::class, 'product_tenant_id')->latest('id');
    }

    public function migrationStatuses()
    {
        return $this->hasMany(ProductTenantMigrationStatus::class, 'product_tenant_id');
    }
}
