<?php

namespace App\Console\Commands\Saas;

use App\Services\Saas\TenantProvisioner;
use Illuminate\Console\Command;

class CreateTenant extends Command
{
    protected $signature = 'saas:create-tenant
        {company : Nama perusahaan}
        {slug : Slug unik tenant (huruf kecil/angka/underscore)}
        {email : Email pemilik tenant}
        {--plan= : Slug plan (default trial plan)}
        {--domain= : Domain primer kustom (default slug.central_domain)}
        {--sync : Jalankan provisioning sinkron (tanpa antrean)}';

    protected $description = 'Mendaftarkan tenant baru (record central + dispatch provisioning).';

    public function handle(TenantProvisioner $provisioner): int
    {
        $tenant = $provisioner->createTenant(
            $this->argument('company'),
            $this->argument('slug'),
            $this->argument('email'),
            $this->option('plan'),
            $this->option('domain'),
        );

        $this->info('Tenant dibuat: '.$tenant->getKey().' ('.$tenant->slug.')');
        $this->line('Database: '.$tenant->database_name);
        $this->line('Domain: '.($tenant->domains()->where('is_primary', true)->value('domain')));

        if ($this->option('sync')) {
            $jobId = $tenant->provisioningJobs()->latest()->value('id') ?? \App\Models\Saas\TenantProvisioningJob::create(['tenant_id' => $tenant->getKey(), 'status' => 'queued'])->getKey();
            $this->call('saas:provision-tenant', ['tenant' => $tenant->getKey(), '--job' => (string) $jobId]);
        } else {
            $this->line('Provisioning job di-dispatch ke antrean. Jalankan worker atau: php artisan saas:provision-tenant '.$tenant->slug.' --sync-job');
        }
        return self::SUCCESS;
    }
}
