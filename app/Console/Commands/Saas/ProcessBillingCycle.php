<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Services\Saas\NotificationService;
use App\Services\Saas\SubscriptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessBillingCycle extends Command
{
    protected $signature = 'saas:billing-cycle {--json : Keluarkan hasil sebagai JSON}';

    protected $description = 'Proses siklus langganan: lifecycle, scheduled change, recurring invoice, dunning.';

    public function handle(SubscriptionService $subscriptions, NotificationService $notifications): int
    {
        $stats = $subscriptions->processLifecycle($notifications);
        $stats['scheduled'] = $subscriptions->applyScheduled();
        $stats['recurring_invoices'] = $subscriptions->recurringInvoices();
        $stats['dunning'] = $subscriptions->dunning($notifications);
        try {
            $stats = array_merge($stats, app(\App\Services\Saas\TenantPlanService::class)->processLifecycle());
        } catch (\Throwable $e) {
            report($e);
        }

        // Monitoring: langganan past_due mencatat audit untuk dashboard.
        if ($stats['past_due'] > 0 || $stats['expired'] > 0) {
            try {
                SaasAuditLog::create([
                    'action' => 'billing.cycle',
                    'detail' => 'past_due='.$stats['past_due'].' expired='.$stats['expired'].' recurring='.$stats['recurring_invoices'],
                ]);
            } catch (\Throwable) {
            }
        }
        if ($this->option('json')) {
            $this->line(json_encode($stats));
            return self::SUCCESS;
        }
        $this->info(json_encode($stats));

        return self::SUCCESS;
    }
}
