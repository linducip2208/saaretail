<?php

namespace Database\Seeders;

use App\Models\Saas\FeatureEntitlement;
use App\Models\Saas\Plan;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasRolePermission;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\TenantDatabaseServer;
use Illuminate\Database\Seeder;

class SaasSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'superadmin' => ['Superadmin SaaS', ['*']],
            'administrator' => ['Administrator', ['tenants.manage', 'billing.view', 'billing.manage', 'plans.view', 'plans.manage', 'products.view', 'products.manage', 'products.audit', 'servers.manage', 'support.manage', 'resellers.manage', 'staff.manage', 'audit.view', 'monitoring.view', 'cms.manage', 'reports.view']],
            'product_manager' => ['Product Manager', ['products.view', 'products.manage', 'products.audit', 'reports.view']],
            'auditor' => ['Auditor', ['audit.view', 'billing.view', 'tenants.view', 'monitoring.view', 'products.view', 'products.audit', 'reports.view']],
            'viewer' => ['Viewer', ['products.view', 'reports.view']],
            'finance' => ['Finance', ['billing.view', 'billing.manage', 'plans.view', 'audit.view', 'tenants.view', 'reports.view']],
            'support' => ['Support', ['support.manage', 'tenants.view', 'audit.view']],
            'sales' => ['Sales', ['resellers.manage', 'plans.view', 'tenants.view', 'billing.view', 'cms.manage', 'reports.view']],
            'webmaster' => ['Webmaster', ['cms.manage', 'cms.assets']],
            'technical_ops' => ['Technical Operations', ['products.view', 'products.manage', 'products.audit', 'servers.manage', 'plans.manage', 'tenants.manage', 'monitoring.view', 'reports.view']],
            'reseller' => ['Reseller', ['reseller.view']],
            'billing' => ['Billing SaaS', ['billing.view', 'billing.manage']],
            'customer' => ['Pelanggan SaaS', []],
        ];
        foreach ($roles as $slug => [$name, $permissions]) {
            $role = SaasRole::firstOrCreate(['slug' => $slug], ['name' => $name]);
            foreach ($permissions as $perm) {
                SaasRolePermission::firstOrCreate(['saas_role_id' => $role->getKey(), 'permission' => $perm]);
            }
        }

        TenantDatabaseServer::firstOrCreate(
            ['name' => 'db-utama-1'],
            ['host' => '127.0.0.1', 'port' => 3306, 'is_default' => true, 'active' => true, 'capacity' => 100]
        );

        app(\App\Services\Saas\ProductRegistryService::class)->ensureDefaults();

        $plans = [
            ['slug' => 'starter', 'name' => 'Starter', 'price_monthly' => 99000, 'price_quarterly' => 279000, 'price_yearly' => 990000, 'trial_days' => 14, 'max_outlets' => 1, 'max_users' => 3, 'max_products' => 1, 'max_storage_mb' => 512, 'max_transactions_monthly' => 2000, 'api_quota_monthly' => 10000],
            ['slug' => 'pro', 'name' => 'Pro', 'price_monthly' => 249000, 'price_quarterly' => 699000, 'price_yearly' => 2490000, 'trial_days' => 14, 'max_outlets' => 3, 'max_users' => 10, 'max_products' => 3, 'max_storage_mb' => 2048, 'max_transactions_monthly' => 20000, 'api_quota_monthly' => 100000],
            ['slug' => 'business', 'name' => 'Business', 'price_monthly' => 499000, 'price_quarterly' => 1399000, 'price_yearly' => 4990000, 'trial_days' => 14, 'max_outlets' => 10, 'max_users' => 50, 'max_products' => null, 'max_storage_mb' => 10240, 'max_transactions_monthly' => null, 'api_quota_monthly' => null],
        ];
        foreach ($plans as $p) {
            $plan = Plan::firstOrCreate(['slug' => $p['slug']], $p + ['description' => 'Paket '.$p['name'], 'active' => true]);
            foreach (['pos', 'inventory', 'purchasing', 'crm', 'loyalty', 'reports', 'cms', 'flutter_api'] as $f) {
                FeatureEntitlement::firstOrCreate(['plan_id' => $plan->getKey(), 'feature_key' => $f], ['enabled' => true]);
            }
        }

        // Landing SAAS CORE aktif secara default saat seed; dapat diubah admin CMS.
        foreach ([
            'saas_landing_enabled' => '1',
            'site_name' => 'SAAS CORE',
            'tagline' => 'Satu Platform. Enam Solusi. Bisnis Tanpa Batas.',
            'landing_template' => 'mockup',
            'landing_badge' => 'SAAS CORE — One Platform. Six Solutions.',
            'landing_title' => 'Satu Platform. Enam Solusi. Bisnis Tanpa Batas.',
            'landing_subtitle' => 'SAAS CORE menghadirkan ekosistem aplikasi bisnis dalam satu platform, dengan database terisolasi per tenant, keamanan enterprise, multi-cabang, dan laporan bisnis terintegrasi.',
            'landing_cta_primary' => 'Mulai Uji Coba Gratis 14 Hari',
            'landing_cta_secondary' => 'Lihat Demo',
            'landing_meta_title' => 'SAAS CORE — Satu Platform. Enam Solusi. Bisnis Tanpa Batas.',
            'landing_meta_description' => 'Ekosistem aplikasi bisnis dalam satu platform SaaS dengan database terisolasi per tenant, multi-cabang, laporan real-time, dan keamanan enterprise.',
            'pricing_title' => 'Paket Berlangganan Fleksibel',
            'pricing_subtitle' => 'Pilih paket sesuai kebutuhan. Harga diambil langsung dari katalog billing SAAS CORE.',
        ] as $key => $value) {
            SaasCmsSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        // Add-on berbayar (harga dikelola superadmin; default 0 = sesuai kontrak).
        $addons = [
            ['code' => 'additional_outlet', 'name' => 'Additional Outlet', 'feature_key' => 'max_outlets', 'limit_value' => '1', 'description' => 'Penambahan cabang'],
            ['code' => 'additional_user', 'name' => 'Additional User', 'feature_key' => 'max_users', 'limit_value' => '1', 'description' => 'Penambahan pengguna'],
            ['code' => 'additional_storage', 'name' => 'Additional Storage', 'feature_key' => 'max_storage_mb', 'limit_value' => '1024', 'description' => 'Kapasitas penyimpanan tambahan'],
            ['code' => 'advanced_reports', 'name' => 'Advanced Reports', 'feature_key' => 'advanced_reports', 'limit_value' => null, 'description' => 'Analitik lanjutan'],
            ['code' => 'custom_domain', 'name' => 'Custom Domain', 'feature_key' => 'custom_domain', 'limit_value' => null, 'description' => 'Domain perusahaan'],
            ['code' => 'white_label', 'name' => 'White-Label', 'feature_key' => 'white_label', 'limit_value' => null, 'description' => 'Branding khusus'],
            ['code' => 'api_integration', 'name' => 'API Integration', 'feature_key' => 'api_integration', 'limit_value' => null, 'description' => 'Integrasi sistem'],
            ['code' => 'premium_support', 'name' => 'Premium Support', 'feature_key' => 'premium_support', 'limit_value' => null, 'description' => 'Dukungan prioritas'],
            ['code' => 'ai_business_assistant', 'name' => 'AI Business Assistant', 'feature_key' => 'ai_assistant', 'limit_value' => null, 'description' => 'Analisis bisnis berbasis AI'],
        ];
        foreach ($addons as $a) {
            \App\Models\Saas\PlanAddon::firstOrCreate(
                ['code' => $a['code']],
                $a + ['price_monthly' => 0, 'price_quarterly' => 0, 'price_yearly' => 0, 'active' => true]
            );
        }
    }
}
