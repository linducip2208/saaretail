<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Plan;
use App\Models\Saas\Product;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantDatabaseServer;
use App\Models\Saas\TenantProvisioningJob;
use App\Models\Saas\TenantUserIndex;
use App\Models\Saas\UsageMetric;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::guard('saas')->user();
        $mine = Tenant::when(! $user->isSuperadmin(), fn ($q) => $q->where('owner_saas_user_id', $user->getKey()));

        $servers = $user->isSuperadmin() ? TenantDatabaseServer::all() : collect();
        foreach ($servers as $s) {
            $s->reachable = (bool) @fsockopen((string) $s->host, (int) $s->port, $no, $str, 2);
        }

        $activeSubs = Subscription::with('plan')->whereIn('status', ['active', 'trial'])->get();
        $mrr = $activeSubs->where('status', 'active')->sum(function (Subscription $s) {
            $plan = $s->plan;
            if (! $plan) {
                return 0;
            }
            return match ($s->billing_cycle) {
                'yearly' => (int) floor($plan->price_yearly / 12),
                'quarterly' => (int) floor(($plan->price_quarterly ?: $plan->price_monthly * 3) / 3),
                default => (int) $plan->price_monthly,
            };
        });

        // Growth 6 bulan terakhir dari data nyata.
        $growth = [];
        $tenantDates = Tenant::pluck('created_at');
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $growth[$month] = $tenantDates->filter(fn ($d) => $d && $d->format('Y-m') === $month)->count();
        }

        $failedJobsCount = 0;
        try {
            $failedJobsCount = DB::connection(config('queue.failed.database'))->table(config('queue.failed.table', 'failed_jobs'))->count();
        } catch (\Throwable) {
            $failedJobsCount = 0;
        }

        return view('saas.dashboard', [
            'isSuper' => $user->isSuperadmin(),
            'tenantsTotal' => (clone $mine)->count(),
            'tenantsActive' => (clone $mine)->where('status', 'active')->count(),
            'tenantsPending' => (clone $mine)->where('status', 'pending')->count(),
            'tenantsTrial' => Subscription::where('status', 'trial')->count(),
            'tenantsSuspended' => (clone $mine)->where('status', 'suspended')->count(),
            'tenantsExpired' => Subscription::where('status', 'expired')->count(),
            'tenantsArchived' => (clone $mine)->where('status', 'archived')->count(),
            'tenantsFailed' => TenantProvisioningJob::where('status', 'failed')->count(),
            'pendingJobs' => TenantProvisioningJob::whereIn('status', ['queued', 'running'])->count(),
            'failedJobs' => $user->isSuperadmin()
                ? TenantProvisioningJob::with('tenant')->where('status', 'failed')->latest()->limit(5)->get()
                : collect(),
            'activeSubscriptions' => Subscription::where('status', 'active')->count(),
            'totalUsers' => TenantUserIndex::distinct('email')->count('email'),
            'totalBranches' => (int) UsageMetric::where('metric_key', 'outlets')
                ->whereDate('period', now()->startOfMonth()->toDateString())->sum('value'),
            'revenuePaid' => (int) SubscriptionInvoice::where('status', 'paid')->sum('amount'),
            'invoicesPending' => SubscriptionInvoice::where('status', 'pending')->count(),
            'outstanding' => (int) SubscriptionInvoice::where('status', 'pending')->sum('amount'),
            'failedPayments' => SubscriptionPayment::where('status', 'failed')->count(),
            'mrr' => (int) $mrr,
            'arr' => (int) $mrr * 12,
            'churnCount' => Subscription::whereIn('status', ['cancelled', 'expired', 'suspended'])->count(),
            'productAdoption' => Product::withCount(['entitlements as enabled_count' => fn ($q) => $q->where('status', 'enabled')])->orderByDesc('enabled_count')->get(),
            'growth' => $growth,
            'failedQueueJobs' => $failedJobsCount,
            'securityEvents24h' => SaasAuditLog::where('action', 'like', 'auth.%')->where('created_at', '>=', now()->subDay())->count(),
            'maintenanceMode' => app()->isDownForMaintenance(),
            'queueDriver' => config('queue.default'),
            'backupTenants' => count(glob(storage_path('app/backups').'/*', GLOB_ONLYDIR) ?: []),
            'servers' => $servers,
            'recentTenants' => (clone $mine)->latest()->limit(10)->get(),
            'plansActive' => Plan::where('active', true)->count(),
        ]);
    }
}
