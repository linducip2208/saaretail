<?php

namespace App\Jobs\Saas;

use App\Services\Saas\TenantDatabaseManager;
use App\Services\Saas\TenantProvisioner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class ProvisionTenantJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $tenantId,
        public int $provisioningJobId,
    ) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('tenant-provision-'.$this->tenantId))->expireAfter(600)];
    }

    public function handle(TenantProvisioner $provisioner): void
    {
        // Pastikan job tidak mewarisi konteks tenant pengirim.
        app(TenantDatabaseManager::class)->restoreCentral();
        $provisioner->provision($this->tenantId, $this->provisioningJobId);
    }

    public function failed(\Throwable $e): void
    {
        \App\Models\Saas\TenantProvisioningLog::create([
            'provisioning_job_id' => $this->provisioningJobId,
            'step' => 'job_failed',
            'status' => 'failed',
            'detail' => substr($e->getMessage(), 0, 2000),
        ]);
    }
}
