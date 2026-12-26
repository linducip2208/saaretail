<?php

namespace App\Models\Saas;

class Reseller extends SaasModel
{
    protected $fillable = [
        'user_id', 'name', 'code', 'email', 'phone', 'commission_percent', 'tenant_quota', 'active',
        'parent_reseller_id', 'parent_commission_percent',
        'brand_name', 'logo_url', 'primary_color', 'email_from_name',
        'brand_tagline', 'brand_description', 'favicon_url', 'login_background_url',
        'support_email', 'support_phone', 'website_url', 'secondary_color', 'accent_color',
        'theme', 'email_from_address', 'email_footer', 'invoice_prefix',
        'custom_domain', 'custom_domain_verified_at', 'custom_domain_token',
        'white_label_enabled', 'hide_platform_branding',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean', 'commission_percent' => 'decimal:2', 'tenant_quota' => 'integer', 'theme' => 'array',
            'parent_commission_percent' => 'decimal:2',
            'custom_domain_verified_at' => 'datetime', 'white_label_enabled' => 'boolean',
            'hide_platform_branding' => 'boolean',
        ];
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_reseller_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_reseller_id');
    }

    public function user()
    {
        return $this->belongsTo(SaasUser::class, 'user_id');
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'reseller_id');
    }

    public function commissions()
    {
        return $this->hasMany(ResellerCommission::class);
    }

    public function payouts()
    {
        return $this->hasMany(ResellerPayout::class);
    }
}
