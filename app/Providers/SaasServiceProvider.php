<?php

namespace App\Providers;

use App\Console\Commands\Saas\BackupTenant;
use App\Console\Commands\Saas\CollectUsage;
use App\Console\Commands\Saas\CreateSuperadmin;
use App\Console\Commands\Saas\CreateTenant;
use App\Console\Commands\Saas\EnsureTenantOwner;
use App\Console\Commands\Saas\ForEachTenant;
use App\Console\Commands\Saas\HealthCheck;
use App\Console\Commands\Saas\RestoreTenant;
use App\Console\Commands\Saas\RotateTenantCredentials;
use App\Console\Commands\Saas\MigrateCentral;
use App\Console\Commands\Saas\MoveTenant;
use App\Console\Commands\Saas\AuditProducts;
use App\Console\Commands\Saas\BackfillProductTenants;
use App\Console\Commands\Saas\IsolateProductMedia;
use App\Console\Commands\Saas\MonitorSystem;
use App\Console\Commands\Saas\SeedTenantIndustryRoles;
use App\Console\Commands\Saas\ProcessBillingCycle;
use App\Console\Commands\Saas\ProcessEventOutbox;
use App\Console\Commands\Saas\RunScheduledReports;
use App\Console\Commands\Saas\ProvisionTenant;
use App\Console\Commands\Saas\RetryNotifications;
use App\Console\Commands\Saas\SyncProductRepositories;
use App\Console\Commands\Saas\ResetTenantOwnerPassword;
use App\Console\Commands\Saas\TenantMigrate;
use App\Console\Commands\Saas\TenantsList;
use Illuminate\Support\ServiceProvider;

class SaasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            \App\Services\Saas\TenantDatabaseManager::class,
            fn () => new \App\Services\Saas\TenantDatabaseManager
        );
        $this->app->singleton(
            \App\Services\Saas\EntitlementService::class,
            fn ($app) => new \App\Services\Saas\EntitlementService(
                $app->make(\App\Services\Saas\TenantDatabaseManager::class)
            )
        );
        $this->app->singleton(
            \App\Services\Saas\TenantProvisioner::class,
            fn ($app) => new \App\Services\Saas\TenantProvisioner(
                $app->make(\App\Services\Saas\TenantDatabaseManager::class)
            )
        );
        $this->app->singleton(\App\Services\Saas\ProductTenantDatabaseManager::class);
        $this->app->singleton(\App\Services\Saas\ProductAdapterRegistry::class);
        $this->app->singleton(\App\Services\Saas\ProductTenantProvisioner::class, function ($app) {
            return new \App\Services\Saas\ProductTenantProvisioner(
                $app->make(\App\Services\Saas\ProductTenantDatabaseManager::class),
                $app->make(\App\Services\Saas\ProductAdapterRegistry::class)
            );
        });
        $this->app->bind(
            \App\Services\Saas\Domain\DomainVerificationResolver::class,
            \App\Services\Saas\Domain\DnsDomainVerificationResolver::class
        );
        $this->app->singleton(\App\Services\Saas\ProductBlueprintService::class);
        $this->app->singleton(\App\Services\Saas\WhiteLabelService::class, function ($app) {
            return new \App\Services\Saas\WhiteLabelService(
                $app->make(\App\Services\Saas\Domain\DomainVerificationResolver::class)
            );
        });
        $this->app->singleton(
            \App\Services\Saas\CentralAuthService::class,
            fn ($app) => new \App\Services\Saas\CentralAuthService(
                $app->make(\App\Services\Saas\TenantDatabaseManager::class)
            )
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MigrateCentral::class,
                CreateTenant::class,
                CreateSuperadmin::class,
                EnsureTenantOwner::class,
                ForEachTenant::class,
                ProvisionTenant::class,
                TenantsList::class,
                TenantMigrate::class,
                HealthCheck::class,
                RestoreTenant::class,
                RotateTenantCredentials::class,
                BackupTenant::class,
                MoveTenant::class,
                CollectUsage::class,
                ProcessBillingCycle::class,
                RetryNotifications::class,
                MonitorSystem::class,
                SyncProductRepositories::class,
                AuditProducts::class,
                BackfillProductTenants::class,
                IsolateProductMedia::class,
                SeedTenantIndustryRoles::class,
                RunScheduledReports::class,
                ProcessEventOutbox::class,
                ResetTenantOwnerPassword::class,
            ]);
        }

        if (file_exists(base_path('routes/saas.php'))) {
            $this->loadRoutesFrom(base_path('routes/saas.php'));
        }
        if (file_exists(base_path('routes/core.php'))) {
            $this->loadRoutesFrom(base_path('routes/core.php'));
        }

        // Testing (sqlite :memory:): central ikut migrasi RefreshDatabase agar
        // suite legacy (414) dan suite SaaS berbagi skema tanpa artisan manual.
        if ($this->app->runningUnitTests()) {
            $this->loadMigrationsFrom(database_path('saas-migrations'));
        }
    }
}
