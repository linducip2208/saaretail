<?php

namespace App\Models\Saas;

class Product extends SaasModel
{
    protected $table = 'saas_products';
    public const STATUSES = ['draft', 'development', 'published', 'active', 'maintenance', 'deprecated', 'archived'];

    public const TRANSITIONS = [
        'draft' => ['development', 'published', 'archived'],
        'development' => ['draft', 'published', 'archived'],
        'published' => ['active', 'maintenance', 'deprecated', 'archived'],
        'active' => ['maintenance', 'deprecated', 'archived'],
        'maintenance' => ['active', 'deprecated', 'archived'],
        'deprecated' => ['archived', 'active'],
        'archived' => [],
    ];

    protected $fillable = [
        'slug', 'name', 'description', 'logo', 'icon', 'category', 'version',
        'api_base_path', 'app_route', 'min_core_version', 'max_core_version',
        'status', 'release_channel', 'maintenance_status', 'subscription_eligible',
        'docs_url', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'subscription_eligible' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function versions()
    {
        return $this->hasMany(ProductVersion::class);
    }

    public function entitlements()
    {
        return $this->hasMany(TenantProductEntitlement::class);
    }

    public function licenses()
    {
        return $this->hasMany(ProductLicense::class);
    }

    public function isAvailable(): bool
    {
        return in_array($this->status, ['published', 'active'], true);
    }
}
