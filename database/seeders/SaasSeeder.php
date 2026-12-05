<?php

namespace Database\Seeders;

use App\Models\Saas\FeatureEntitlement;
use App\Models\Saas\Plan;
use App\Models\Saas\SaasRole;
use App\Models\Saas\TenantDatabaseServer;
use Illuminate\Database\Seeder;

class SaasSeeder extends Seeder
{
    public function run(): void
    {
        SaasRole::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Superadmin SaaS']);
        SaasRole::firstOrCreate(['slug' => 'customer'], ['name' => 'Pelanggan SaaS']);
        SaasRole::firstOrCreate(['slug' => 'billing'], ['name' => 'Billing SaaS']);

        TenantDatabaseServer::firstOrCreate(
            ['name' => 'db-utama-1'],
            ['host' => '127.0.0.1', 'port' => 3306, 'is_default' => true, 'active' => true, 'capacity' => 100]
        );

        $plans = [
            ['slug' => 'starter', 'name' => 'Starter', 'price_monthly' => 99000, 'price_yearly' => 990000, 'trial_days' => 14, 'max_outlets' => 1, 'max_users' => 3, 'max_storage_mb' => 512, 'max_transactions_monthly' => 2000],
            ['slug' => 'pro', 'name' => 'Pro', 'price_monthly' => 249000, 'price_yearly' => 2490000, 'trial_days' => 14, 'max_outlets' => 3, 'max_users' => 10, 'max_storage_mb' => 2048, 'max_transactions_monthly' => 20000],
            ['slug' => 'business', 'name' => 'Business', 'price_monthly' => 499000, 'price_yearly' => 4990000, 'trial_days' => 14, 'max_outlets' => 10, 'max_users' => 50, 'max_storage_mb' => 10240, 'max_transactions_monthly' => null],
        ];
        foreach ($plans as $p) {
            $plan = Plan::firstOrCreate(['slug' => $p['slug']], $p + ['description' => 'Paket '.$p['name'], 'active' => true]);
            foreach (['pos', 'inventory', 'purchasing', 'crm', 'loyalty', 'reports', 'cms', 'flutter_api'] as $f) {
                FeatureEntitlement::firstOrCreate(['plan_id' => $plan->getKey(), 'feature_key' => $f], ['enabled' => true]);
            }
        }
    }
}
