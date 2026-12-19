<?php

namespace App\Services\Saas;

use App\Models\Saas\Reseller;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantBrandingProfile;
use App\Services\Saas\Domain\DomainVerificationResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * White-label: resolusi branding (tenant > reseller > default SAAS CORE),
 * custom domain token + verifikasi DNS TXT, dan payload branding publik.
 */
class WhiteLabelService
{
    public const DEFAULT_BRAND = [
        'source' => 'default',
        'brand_name' => 'SAAS CORE',
        'tagline' => 'Multi-Product SaaS Platform',
        'description' => 'Platform manajemen multi-produk POS.',
        'logo_url' => null,
        'favicon_url' => null,
        'primary_color' => '#2563eb',
        'secondary_color' => '#0f172a',
        'accent_color' => '#3b82f6',
        'theme' => [],
        'email_from_name' => 'SAAS CORE',
        'email_from_address' => null,
        'email_footer' => null,
        'invoice_prefix' => 'INV',
        'hide_platform_branding' => false,
        'support_email' => null,
        'support_phone' => null,
        'website_url' => null,
        'login_background_url' => null,
        'custom_domain' => null,
    ];

    public function __construct(private DomainVerificationResolver $resolver) {}

    public function brandForReseller(Reseller $reseller): array
    {
        return array_merge(self::DEFAULT_BRAND, array_filter([
            'source' => 'reseller',
            'brand_name' => $reseller->brand_name ?: $reseller->name,
            'tagline' => $reseller->brand_tagline,
            'description' => $reseller->brand_description,
            'logo_url' => $reseller->logo_url,
            'favicon_url' => $reseller->favicon_url,
            'primary_color' => $reseller->primary_color,
            'secondary_color' => $reseller->secondary_color,
            'accent_color' => $reseller->accent_color,
            'theme' => $reseller->theme ?: null,
            'email_from_name' => $reseller->email_from_name ?: ($reseller->brand_name ?: $reseller->name),
            'email_from_address' => $reseller->email_from_address,
            'email_footer' => $reseller->email_footer,
            'invoice_prefix' => $reseller->invoice_prefix,
            'hide_platform_branding' => (bool) $reseller->hide_platform_branding,
            'support_email' => $reseller->support_email,
            'support_phone' => $reseller->support_phone,
            'website_url' => $reseller->website_url,
            'login_background_url' => $reseller->login_background_url,
            'custom_domain' => $reseller->custom_domain,
        ], fn ($v) => $v !== null && $v !== '')) + ['source' => 'reseller'];
    }

    public function brandForTenant(Tenant $tenant): array
    {
        $profile = TenantBrandingProfile::where('tenant_id', $tenant->getKey())->where('active', true)->first();
        if ($profile && $this->profileHasBranding($profile, $tenant)) {
            return array_merge(self::DEFAULT_BRAND, array_filter([
                'source' => 'tenant',
                'brand_name' => $profile->display_name ?: $tenant->company_name,
                'logo_url' => $profile->logo_url,
                'favicon_url' => $profile->favicon_url,
                'primary_color' => $profile->primary_color,
                'secondary_color' => $profile->secondary_color,
                'accent_color' => $profile->accent_color,
                'theme' => $profile->theme ?: null,
                'email_from_name' => $profile->email_from_name,
                'email_from_address' => $profile->email_from_address,
                'email_footer' => $profile->email_footer,
                'invoice_prefix' => $profile->invoice_prefix,
                'hide_platform_branding' => (bool) $profile->hide_platform_branding,
                'custom_domain' => $profile->custom_domain,
            ], fn ($v) => $v !== null && $v !== '')) + ['source' => 'tenant', 'brand_name' => $profile->display_name ?: $tenant->company_name];
        }
        if ($tenant->reseller_id) {
            $reseller = Reseller::find($tenant->reseller_id);
            if ($reseller && $reseller->active && $reseller->white_label_enabled) {
                return $this->brandForReseller($reseller);
            }
        }

        return array_merge(self::DEFAULT_BRAND, [
            'source' => 'default',
            'brand_name' => $tenant->company_name ?: self::DEFAULT_BRAND['brand_name'],
        ]);
    }

    private function profileHasBranding(TenantBrandingProfile $profile, Tenant $tenant): bool
    {
        if ($profile->display_name && $profile->display_name !== $tenant->company_name) {
            return true;
        }

        foreach ([
            'logo_url', 'favicon_url', 'primary_color', 'secondary_color', 'accent_color',
            'email_from_name', 'email_from_address', 'email_footer', 'invoice_prefix', 'custom_domain',
        ] as $field) {
            if ($profile->{$field}) {
                return true;
            }
        }

        return (bool) $profile->hide_platform_branding;
    }

    public function brandForDomain(string $domain): ?array
    {
        $domain = strtolower(trim($domain));
        if ($domain === '') {
            return null;
        }
        $profile = TenantBrandingProfile::where('custom_domain', $domain)
            ->whereNotNull('domain_verified_at')->where('active', true)->first();
        if ($profile && $profile->tenant) {
            return $this->brandForTenant($profile->tenant);
        }
        $reseller = Reseller::where('custom_domain', $domain)
            ->whereNotNull('custom_domain_verified_at')->where('active', true)
            ->where('white_label_enabled', true)->first();
        if ($reseller) {
            return $this->brandForReseller($reseller);
        }

        return null;
    }

    public function issueToken(Reseller|TenantBrandingProfile $model): string
    {
        $token = 'saas-verify-'.Str::random(32);
        if ($model instanceof Reseller) {
            $model->update(['custom_domain_token' => $token, 'custom_domain_verified_at' => null]);
        } else {
            $model->update(['domain_token' => $token, 'domain_verified_at' => null]);
        }

        return $token;
    }

    public function verifyDomain(Reseller|TenantBrandingProfile $model): bool
    {
        $domain = strtolower(trim((string) $model->custom_domain));
        $token = $model instanceof Reseller ? $model->custom_domain_token : $model->domain_token;
        if ($domain === '' || ! $token) {
            return false;
        }
        $expected = 'saas-verify='.$token;
        $records = $this->resolver->txtRecords($domain);
        $verified = false;
        foreach ($records as $record) {
            $value = trim((string) $record, " \t\n\r\0\x0B\"");
            if (hash_equals($expected, $value) || hash_equals($token, $value)) {
                $verified = true;
                break;
            }
        }
        if ($model instanceof Reseller) {
            $model->update(['custom_domain_verified_at' => $verified ? now() : null]);
        } else {
            $model->update(['domain_verified_at' => $verified ? now() : null]);
        }

        return $verified;
    }

    public function findByVerificationToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $profile = TenantBrandingProfile::where('domain_token', $token)->first();
        if ($profile) {
            return ['type' => 'tenant', 'domain' => $profile->custom_domain, 'token' => $token];
        }
        $reseller = Reseller::where('custom_domain_token', $token)->first();
        if ($reseller) {
            return ['type' => 'reseller', 'domain' => $reseller->custom_domain, 'token' => $token];
        }

        return null;
    }

    public function publicPayload(array $brand): array
    {
        return [
            'source' => $brand['source'] ?? 'default',
            'brand_name' => $brand['brand_name'] ?? self::DEFAULT_BRAND['brand_name'],
            'tagline' => $brand['tagline'] ?? null,
            'description' => $brand['description'] ?? null,
            'logo_url' => $brand['logo_url'] ?? null,
            'favicon_url' => $brand['favicon_url'] ?? null,
            'primary_color' => $brand['primary_color'] ?? '#2563eb',
            'secondary_color' => $brand['secondary_color'] ?? '#0f172a',
            'accent_color' => $brand['accent_color'] ?? '#3b82f6',
            'theme' => $brand['theme'] ?? [],
            'email_from_name' => $brand['email_from_name'] ?? null,
            'email_footer' => $brand['email_footer'] ?? null,
            'hide_platform_branding' => (bool) ($brand['hide_platform_branding'] ?? false),
            'support_email' => $brand['support_email'] ?? null,
            'support_phone' => $brand['support_phone'] ?? null,
            'website_url' => $brand['website_url'] ?? null,
            'login_background_url' => $brand['login_background_url'] ?? null,
            'custom_domain' => $brand['custom_domain'] ?? null,
        ];
    }

    public function ensureTenantProfile(Tenant $tenant): TenantBrandingProfile
    {
        return TenantBrandingProfile::firstOrCreate(
            ['tenant_id' => $tenant->getKey()],
            ['display_name' => $tenant->company_name, 'active' => true]
        );
    }

    public function isValidDomain(string $domain): bool
    {
        return (bool) preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i', $domain);
    }
}
