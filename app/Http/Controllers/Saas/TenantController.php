<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Plan;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProvisioningJob;
use App\Models\Saas\TenantStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    private function scope()
    {
        $user = Auth::guard('saas')->user();
        return Tenant::when(! $user->isSuperadmin(), fn ($q) => $q->where('owner_saas_user_id', $user->getKey()));
    }

    public function index()
    {
        return view('saas.tenants', ['tenants' => $this->scope()->with('activeSubscription.plan')->latest()->paginate(20)]);
    }

    public function show(Tenant $tenant)
    {
        $this->authorizeTenant($tenant);
        $tenant->load(['domains', 'connection', 'subscriptions.plan', 'subscriptions.invoices.payments', 'provisioningJobs.logs', 'statuses']);
        $migrations = \App\Models\Saas\TenantMigrationStatus::where('tenant_id', $tenant->getKey())->orderBy('migration')->get();
        $usage = \App\Models\Saas\UsageMetric::where('tenant_id', $tenant->getKey())->orderByDesc('period')->limit(20)->get();
        $report = app(\App\Services\Saas\EntitlementService::class)->usageReport($tenant);
        return view('saas.tenant-show', compact('tenant', 'migrations', 'usage', 'report'));
    }

    public function retry(Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $job = TenantProvisioningJob::create(['tenant_id' => $tenant->getKey(), 'status' => 'queued']);
        \App\Jobs\Saas\ProvisionTenantJob::dispatch($tenant->getKey(), $job->getKey());
        SaasAuditLog::create(['tenant_id' => $tenant->getKey(), 'saas_user_id' => Auth::guard('saas')->id(), 'action' => 'tenant.provision_retry', 'detail' => 'Retry manual job '.$job->getKey(), 'ip' => request()->ip()]);
        return back()->with('success', 'Provisioning diulang (job '.$job->getKey().').');
    }

    public function suspend(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        DB::transaction(function () use ($tenant, $data) {
            $tenant->update(['status' => 'suspended', 'suspended_at' => now(), 'subscription_status' => 'suspended']);
            TenantStatus::create(['tenant_id' => $tenant->getKey(), 'status' => 'suspended', 'reason' => $data['reason'] ?? 'Suspended oleh superadmin', 'changed_by_saas_user_id' => Auth::guard('saas')->id()]);
            Subscription::where('tenant_id', $tenant->getKey())->whereIn('status', ['trial', 'active', 'past_due'])->update(['status' => 'suspended']);
        });
        return back()->with('success', 'Tenant disuspend. Data TIDAK dihapus.');
    }

    public function reactivate(Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        DB::transaction(function () use ($tenant) {
            $tenant->update(['status' => 'active', 'suspended_at' => null, 'subscription_status' => 'active']);
            TenantStatus::create(['tenant_id' => $tenant->getKey(), 'status' => 'active', 'reason' => 'Reaktivasi oleh superadmin', 'changed_by_saas_user_id' => Auth::guard('saas')->id()]);
            Subscription::where('tenant_id', $tenant->getKey())->where('status', 'suspended')
                ->update(['status' => 'active', 'current_period_ends_at' => now()->addMonth()]);
        });
        return back()->with('success', 'Tenant diaktifkan kembali.');
    }

    public function changeSubscription(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['plan_slug' => 'required|exists:central.plans,slug', 'billing_cycle' => 'required|in:monthly,yearly']);
        $plan = Plan::where('slug', $data['plan_slug'])->firstOrFail();
        DB::transaction(function () use ($tenant, $plan, $data) {
            Subscription::where('tenant_id', $tenant->getKey())->whereIn('status', ['trial', 'active', 'past_due'])->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            Subscription::create([
                'tenant_id' => $tenant->getKey(), 'plan_id' => $plan->getKey(),
                'billing_cycle' => $data['billing_cycle'], 'status' => 'active',
                'current_period_ends_at' => $data['billing_cycle'] === 'yearly' ? now()->addYear() : now()->addMonth(),
            ]);
            $tenant->update(['subscription_status' => 'active']);
        });
        return back()->with('success', 'Langganan dipindah ke '.$plan->name.'.');
    }

    private function authorizeTenant(Tenant $tenant): void
    {
        $user = Auth::guard('saas')->user();
        if (! $user->isSuperadmin() && $tenant->owner_saas_user_id !== $user->getKey()) {
            abort(404);
        }
    }

    private function authorizeSuper(Tenant $tenant): void
    {
        $this->authorizeTenant($tenant);
        if (! Auth::guard('saas')->user()->isSuperadmin()) {
            abort(403);
        }
    }
}
