<?php

namespace App\Jobs\Saas;

use App\Services\Saas\ProductTenantProvisioner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProvisionProductTenantJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public string $productTenantId, public int $jobId) {}

    public function handle(ProductTenantProvisioner $provisioner): void
    {
        try {
            $provisioner->provision($this->productTenantId, $this->jobId);
        } catch (\Throwable $e) {
            report($e);
            throw $e;
        }
    }
}
