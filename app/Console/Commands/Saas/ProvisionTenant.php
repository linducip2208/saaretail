<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProvisioningJob;
use App\Services\Saas\TenantProvisioner;
use Illuminate\Console\Command;

class ProvisionTenant extends Command
{
    protected $signature = 'saas:provision-tenant
        {tenant : ID atau slug tenant}
        {--job= : ID provisioning job yang dipakai (default: buat baru untuk retry admin)}';

    protected $description = 'Menjalankan provisioning tenant (retry admin / eksekusi sinkron).';

    public function handle(TenantProvisioner $provisioner): int
    {
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->firstOrFail();

        $jobId = $this->option('job')
            ? (int) $this->option('job')
            : TenantProvisioningJob::create(['tenant_id' => $tenant->getKey(), 'status' => 'queued'])->getKey();

        try {
            $provisioner->provision($tenant->getKey(), $jobId);
            $this->info('Provisioning sukses. Tenant '.$tenant->slug.' ACTIVE.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Provisioning gagal: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
