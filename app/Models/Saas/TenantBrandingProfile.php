<?php

namespace App\Models\Saas;

class TenantBrandingProfile extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'display_name', 'logo_url', 'favicon_url', 'primary_color',
        'secondary_color', 'accent_color', 'theme', 'custom_domain', 'domain_verified_at',
        'domain_token', 'email_from_name', 'email_from_address', 'email_footer',
        'invoice_prefix', 'hide_platform_branding', 'active',
    ];

    protected function casts(): array
    {
        return [
            'theme' => 'array',
            'domain_verified_at' => 'datetime',
            'hide_platform_branding' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
