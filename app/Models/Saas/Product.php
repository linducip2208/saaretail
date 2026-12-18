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

    public const DEVELOPMENT_STATUSES = ['planning', 'development', 'beta', 'stable', 'maintenance', 'archived'];

    public const PRODUCTION_STATUSES = ['not_ready', 'ready', 'live', 'maintenance'];

    public const INTEGRATION_STATUSES = ['not_integrated', 'in_progress', 'integrated', 'blocked'];

    protected $fillable = [
        'slug', 'product_code', 'name', 'description', 'logo', 'icon', 'category', 'version',
        'api_base_path', 'app_route', 'min_core_version', 'max_core_version',
        'status', 'release_channel', 'maintenance_status', 'subscription_eligible',
        'docs_url', 'repository_url', 'repository_provider', 'repository_visibility',
        'repository_status', 'repository_default_branch', 'repository_last_commit_sha',
        'repository_last_commit_message', 'repository_last_commit_at', 'repository_latest_release',
        'repository_last_synced_at', 'repository_last_error', 'repository_meta',
        'framework', 'tech_stack', 'development_status', 'production_status',
        'integration_status', 'integration_notes', 'flutter_repo_url', 'last_audit_at',
        'audit_notes', 'is_platform', 'is_tenant_product', 'is_related_repository',
        'related_to_product_id', 'relation_type', 'relation_notes', 'sort_order', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'subscription_eligible' => 'boolean',
            'is_platform' => 'boolean',
            'is_tenant_product' => 'boolean',
            'is_related_repository' => 'boolean',
            'repository_last_commit_at' => 'datetime',
            'repository_last_synced_at' => 'datetime',
            'last_audit_at' => 'datetime',
            'metadata' => 'array',
            'repository_meta' => 'array',
        ];
    }

    public function audits()
    {
        return $this->hasMany(ProductAudit::class)->orderByDesc('audited_at')->orderByDesc('id');
    }

    public function latestAudit()
    {
        return $this->hasOne(ProductAudit::class)->latestOfMany('id');
    }

    public function repositorySyncs()
    {
        return $this->hasMany(ProductRepositorySync::class)->latest('id');
    }

    public function relatedTo()
    {
        return $this->belongsTo(self::class, 'related_to_product_id');
    }

    public function relatedRepositories()
    {
        return $this->hasMany(self::class, 'related_to_product_id');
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

    public function plans()
    {
        return $this->hasMany(ProductPlan::class, 'product_slug', 'slug');
    }

    public function subscriptions()
    {
        return $this->hasMany(ProductSubscription::class, 'product_slug', 'slug');
    }

    public function isAvailable(): bool
    {
        return in_array($this->status, ['published', 'active'], true);
    }
}
