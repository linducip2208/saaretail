<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Plan;
use App\Models\Saas\Product;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProvisioningJob;
use App\Models\Saas\TenantStatus;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    public function __construct(
        private TenantLifecycleService $lifecycle,
        private ProductRegistryService $products,
    ) {}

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
        $tenant->load(['domains', 'connection', 'subscriptions.plan', 'subscriptions.invoices.payments', 'provisioningJobs.logs', 'statuses', 'productEntitlements.product', 'licenses.product.devices', 'addons.addon']);
        $migrations = \App\Models\Saas\TenantMigrationStatus::where('tenant_id', $tenant->getKey())->orderBy('migration')->get();
        $usage = \App\Models\Saas\UsageMetric::where('tenant_id', $tenant->getKey())->orderByDesc('period')->limit(20)->get();
        $report = app(\App\Services\Saas\EntitlementService::class)->usageReport($tenant);
        $availableProducts = Product::whereIn('status', ['published', 'active'])->orderBy('name')->get();
        $availableAddons = \App\Models\Saas\PlanAddon::where('active', true)->orderBy('name')->get();
        $entitledSlugs = $tenant->productEntitlements->filter(fn ($e) => $e->isEnabled())->pluck('product.slug')->all();
        return view('saas.tenant-show', compact('tenant', 'migrations', 'usage', 'report', 'availableProducts', 'availableAddons', 'entitledSlugs'));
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
        $this->lifecycle->suspend($tenant, $data['reason'] ?? 'Suspended oleh superadmin', Auth::guard('saas')->id());
        app(\App\Services\Saas\NotificationService::class)->dispatch('tenant.suspended', [
            'tenant' => $tenant->fresh(),
            'email' => $tenant->owner_email,
            'title' => 'Tenant disuspend',
            'body' => 'Akses tenant '.$tenant->company_name.' sementara dinonaktifkan. Data tetap aman.',
            'payload' => ['tenant_id' => $tenant->getKey()],
        ]);
        return back()->with('success', 'Tenant disuspend. Data TIDAK dihapus.');
    }

    public function reactivate(Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $this->lifecycle->reactivate($tenant, 'Reaktivasi oleh superadmin', Auth::guard('saas')->id());
        app(\App\Services\Saas\NotificationService::class)->dispatch('tenant.reactivated', [
            'tenant' => $tenant->fresh(),
            'email' => $tenant->owner_email,
            'title' => 'Tenant aktif kembali',
            'body' => 'Akses tenant '.$tenant->company_name.' sudah diaktifkan kembali.',
            'payload' => ['tenant_id' => $tenant->getKey()],
        ]);
        return back()->with('success', 'Tenant diaktifkan kembali.');
    }

    public function archive(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        $this->lifecycle->archive($tenant, $data['reason'] ?? 'Diarsipkan oleh superadmin', Auth::guard('saas')->id());
        app(\App\Services\Saas\NotificationService::class)->dispatch('tenant.archived', [
            'tenant' => $tenant->fresh(),
            'email' => $tenant->owner_email,
            'title' => 'Tenant diarsipkan',
            'body' => 'Tenant '.$tenant->company_name.' telah diarsipkan.',
            'payload' => ['tenant_id' => $tenant->getKey()],
        ]);
        return back()->with('success', 'Tenant diarsipkan. Data tetap tersimpan.');
    }

    public function requestDeletion(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        $this->lifecycle->requestDeletion($tenant, $data['reason'] ?? 'Diajukan untuk penghapusan', Auth::guard('saas')->id());
        return back()->with('success', 'Tenant masuk antrean penghapusan (belum dihapus otomatis).');
    }

    public function activateProduct(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['product_slug' => 'required|string|exists:central.saas_products,slug']);
        $ent = $this->products->activate($tenant, $data['product_slug'], 'manual');
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'tenant.product_activated',
            'detail' => 'Produk '.$data['product_slug'].' diaktifkan ('.$ent->source.').',
            'ip' => $request->ip(),
        ]);
        return back()->with('success', 'Produk diaktifkan untuk tenant.');
    }

    public function deactivateProduct(Request $request, Tenant $tenant, Product $product)
    {
        $this->authorizeSuper($tenant);
        $this->products->deactivate($tenant, $product);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'tenant.product_deactivated',
            'detail' => 'Produk '.$product->slug.' dinonaktifkan.',
            'ip' => $request->ip(),
        ]);
        return back()->with('success', 'Produk dinonaktifkan.');
    }

    public function activateAddon(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['addon_id' => 'required|exists:central.plan_addons,id']);
        $addon = \App\Models\Saas\PlanAddon::findOrFail($data['addon_id']);
        \App\Models\Saas\TenantAddon::updateOrCreate(
            ['tenant_id' => $tenant->getKey(), 'addon_id' => $addon->getKey()],
            ['status' => 'active', 'price' => $addon->price_monthly, 'activated_at' => now(), 'expires_at' => null]
        );
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'tenant.addon_activated', 'detail' => 'Add-on '.$addon->code.' diaktifkan.',
        ]);

        return back()->with('success', 'Add-on '.$addon->name.' diaktifkan.');
    }

    public function deactivateAddon(Request $request, Tenant $tenant, \App\Models\Saas\PlanAddon $addon)
    {
        $this->authorizeSuper($tenant);
        \App\Models\Saas\TenantAddon::where('tenant_id', $tenant->getKey())->where('addon_id', $addon->getKey())
            ->update(['status' => 'inactive']);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'tenant.addon_deactivated', 'detail' => 'Add-on '.$addon->code.' dinonaktifkan.',
        ]);

        return back()->with('success', 'Add-on dinonaktifkan.');
    }

    public function schedulePlan(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate([
            'plan_slug' => 'required|exists:central.plans,slug',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'effective_at' => 'required|date|after:now',
        ]);
        $plan = Plan::where('slug', $data['plan_slug'])->firstOrFail();
        app(\App\Services\Saas\SubscriptionService::class)->scheduleChange(
            $tenant, $plan, $data['billing_cycle'], \Illuminate\Support\Carbon::parse($data['effective_at']), Auth::guard('saas')->id()
        );

        return back()->with('success', 'Perubahan plan dijadwalkan pada '.$data['effective_at'].'.');
    }

    public function changeSubscription(Request $request, Tenant $tenant)
    {
        $this->authorizeSuper($tenant);
        $data = $request->validate(['plan_slug' => 'required|exists:central.plans,slug', 'billing_cycle' => 'required|in:monthly,quarterly,yearly']);
        $plan = Plan::where('slug', $data['plan_slug'])->firstOrFail();
        $result = app(\App\Services\Saas\SubscriptionService::class)->changePlan(
            $tenant, $plan, $data['billing_cycle'], Auth::guard('saas')->id(), 'Perubahan oleh superadmin'
        );
        $extra = $result['invoice'] ? ' Invoice prorasi '.$result['invoice']->number.' dibuat.' : '';
        if ($result['credit_note']) {
            $extra .= ' Credit note '.$result['credit_note']->number.' diterbitkan.';
        }
        return back()->with('success', 'Langganan dipindah ke '.$plan->name.'.'.$extra);
    }

    public function updateProfile(Request $request, Tenant $tenant)
    {
        $this->authorizeTenant($tenant);
        $data = $request->validate([
            'company_name' => 'required|string|max:190',
            'legal_name' => 'nullable|string|max:190',
            'tax_id' => 'nullable|string|max:60',
            'business_type' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:60',
            'website_url' => 'nullable|url|max:255',
            'address' => 'nullable|string|max:500',
            'province' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:120',
            'district' => 'nullable|string|max:120',
            'postal_code' => 'nullable|string|max:20',
            'timezone' => 'nullable|string|max:60',
            'billing_email' => 'nullable|email|max:190',
            'billing_address' => 'nullable|string|max:500',
        ]);
        $data['timezone'] = ($data['timezone'] ?? null) ?: 'Asia/Jakarta';
        $tenant->update($data);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'tenant.profile_updated', 'detail' => 'Profil perusahaan diperbarui.', 'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Profil perusahaan disimpan.');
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
