<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\TenantProvisioningJob;
use App\Services\Saas\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitorSystem extends Command
{
    protected $signature = 'saas:monitor {--json : Keluarkan hasil sebagai JSON}';

    protected $description = 'Cek kesehatan sistem (DB central, queue failed jobs, provisioning gagal) dan kirim alert.';

    public function handle(NotificationService $notifications): int
    {
        $checks = [];
        $alerts = [];

        try {
            DB::connection('central')->getPdo();
            Schema::connection('central')->hasTable('tenants');
            $checks['central_db'] = 'ok';
        } catch (\Throwable $e) {
            $checks['central_db'] = 'fail';
            $alerts[] = 'Central DB tidak dapat diakses: '.substr($e->getMessage(), 0, 120);
        }

        $failedJobs = 0;
        try {
            $failedJobs = DB::connection(config('queue.failed.database'))->table(config('queue.failed.table', 'failed_jobs'))->count();
        } catch (\Throwable) {
            $failedJobs = 0;
        }
        $checks['failed_jobs'] = $failedJobs;
        if ($failedJobs > 0) {
            $alerts[] = "Ada {$failedJobs} failed queue job.";
        }

        $failedProvisioning = 0;
        try {
            $failedProvisioning = TenantProvisioningJob::where('status', 'failed')->count();
        } catch (\Throwable) {
        }
        $checks['failed_provisioning'] = $failedProvisioning;
        if ($failedProvisioning > 0) {
            $alerts[] = "Ada {$failedProvisioning} provisioning tenant gagal.";
        }

        $checks['maintenance'] = app()->isDownForMaintenance();
        if ($alerts !== []) {
            try {
                $notifications->dispatch('system.alert', [
                    'title' => 'Alert sistem SaaS',
                    'body' => implode(' | ', $alerts),
                    'payload' => ['checks' => $checks],
                    'channels' => ['in_app'],
                ]);
            } catch (\Throwable) {
            }
        }
        $result = ['status' => $alerts === [] ? 'ok' : 'alert', 'checks' => $checks, 'alerts' => $alerts];
        if ($this->option('json')) {
            $this->line(json_encode($result));
        } else {
            $this->table(['Check', 'Nilai'], collect($checks)->map(fn ($v, $k) => [$k, is_bool($v) ? ($v ? 'ya' : 'tidak') : $v])->values()->all());
        }

        return $alerts === [] ? self::SUCCESS : self::SUCCESS;
    }
}
