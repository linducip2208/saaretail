<?php

namespace App\Models\Saas;

use Illuminate\Database\Eloquent\Concerns\HasUuids;


class Tenant extends SaasModel
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'company_name', 'slug', 'owner_email', 'owner_name', 'owner_saas_user_id', 'reseller_id', 'database_server_id',
        'database_name', 'database_username_enc', 'database_password_enc',
        'status', 'subscription_status', 'provisioned_at', 'suspended_at',
        'archived_at', 'deletion_requested_at', 'metadata',
        'legal_name', 'tax_id', 'business_type', 'phone', 'website_url', 'address',
        'province', 'city', 'district', 'postal_code', 'timezone', 'billing_email', 'billing_address',
    ];

    protected function casts(): array
    {
        return [
            'provisioned_at' => 'datetime',
            'suspended_at' => 'datetime',
            'archived_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function domains()
    {
        return $this->hasMany(TenantDomain::class, 'tenant_id');
    }

    public function connection()
    {
        return $this->hasOne(TenantDatabaseConnection::class, 'tenant_id');
    }

    public function databaseServer()
    {
        return $this->belongsTo(TenantDatabaseServer::class, 'database_server_id');
    }

    public function provisioningJobs()
    {
        return $this->hasMany(TenantProvisioningJob::class, 'tenant_id');
    }

    public function statuses()
    {
        return $this->hasMany(TenantStatus::class, 'tenant_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class, 'tenant_id')->whereIn('status', ['trial', 'active', 'past_due'])->latestOfMany();
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function productEntitlements()
    {
        return $this->hasMany(TenantProductEntitlement::class, 'tenant_id');
    }

    public function licenses()
    {
        return $this->hasMany(ProductLicense::class, 'tenant_id');
    }

    public function addons()
    {
        return $this->hasMany(TenantAddon::class, 'tenant_id');
    }

    public function productSubscriptions()
    {
        return $this->hasMany(ProductSubscription::class, 'tenant_id');
    }

    public function productBranchSeats()
    {
        return $this->hasMany(ProductBranchSeat::class, 'tenant_id');
    }

    public function usageRecords()
    {
        return $this->hasMany(TenantUsageRecord::class, 'tenant_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
