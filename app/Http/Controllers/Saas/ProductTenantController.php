<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductTenantProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductTenantController extends Controller
{
    public function __construct(private ProductTenantProvisioner $provisioner) {}

    public function index(Request $request)
    {
        $query = ProductTenant::with(['tenant', 'product', 'provisioningJobs' => fn ($q) => $q->limit(1)])->latest('id');
        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')->orWhere('slug', 'like', '%'.$q.'%')
                    ->orWhere('database_name', 'like', '%'.$q.'%')
                    ->orWhereHas('tenant', fn ($t) => $t->where('company_name', 'like', '%'.$q.'%')->orWhere('slug', 'like', '%'.$q.'%'));
            });
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($productId = $request->input('product_id')) {
            $query->where('product_id', $productId);
        }

        return view('saas.product-tenants', [
            'productTenants' => $query->paginate(20)->withQueryString(),
            'tenants' => Tenant::orderBy('company_name')->get(['id', 'company_name', 'slug']),
            'products' => Product::where('is_tenant_product', true)->where('is_platform', false)->where('is_related_repository', false)->orderBy('sort_order')->get(),
            'filters' => $request->only(['q', 'status', 'product_id']),
            'counts' => [
                'total' => ProductTenant::count(),
                'active' => ProductTenant::where('status', 'active')->count(),
                'pending' => ProductTenant::whereIn('status', ['pending', 'provisioning'])->count(),
                'failed' => ProductTenant::where('status', 'failed')->count(),
            ],
        ]);
    }

    public function show(ProductTenant $productTenant)
    {
        $productTenant->load(['tenant', 'product', 'databaseServer', 'provisioningJobs.logs', 'migrationStatuses']);

        return view('saas.product-tenant-show', ['pt' => $productTenant]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => 'required|exists:central.tenants,id',
            'product_slug' => 'required|exists:central.saas_products,slug',
        ]);
        $tenant = Tenant::findOrFail($data['tenant_id']);
        $product = Product::where('slug', $data['product_slug'])->firstOrFail();
        $pt = $this->provisioner->create($tenant, $product);
        $this->audit($pt, 'product_tenant.provision_requested', 'Provisioning product tenant '.$pt->slug.' ('.$product->slug.').');

        return redirect()->route('saas.product-tenants.show', $pt->getKey())->with('success', 'Provisioning product tenant '.$pt->slug.' dijadwalkan.');
    }

    public function retry(ProductTenant $productTenant)
    {
        $job = $this->provisioner->retry($productTenant, Auth::guard('saas')->id());
        $this->audit($productTenant, 'product_tenant.retry', 'Retry job '.$job->getKey().' untuk '.$productTenant->slug.'.');

        return back()->with('success', 'Provisioning ulang dijadwalkan (job '.$job->getKey().').');
    }

    public function suspend(ProductTenant $productTenant)
    {
        $productTenant->update(['status' => 'suspended', 'suspended_at' => now()]);
        $this->audit($productTenant, 'product_tenant.suspended', 'Product tenant '.$productTenant->slug.' disuspend.');

        return back()->with('success', 'Product tenant disuspend. Produk lain pada company ini tidak terpengaruh.');
    }

    public function reactivate(ProductTenant $productTenant)
    {
        $productTenant->update(['status' => 'active', 'suspended_at' => null]);
        $this->audit($productTenant, 'product_tenant.reactivated', 'Product tenant '.$productTenant->slug.' diaktifkan kembali.');

        return back()->with('success', 'Product tenant diaktifkan kembali.');
    }

    public function health(ProductTenant $productTenant)
    {
        $ok = $this->provisioner->healthCheck($productTenant);
        $this->audit($productTenant, 'product_tenant.health_check', 'Health check '.$productTenant->slug.': '.($ok ? 'ok' : 'error').'.');

        return back()->with($ok ? 'success' : 'error', $ok ? 'Health check OK.' : 'Health check gagal: '.($productTenant->fresh()->last_error ?? 'cek log.'));
    }

    private function audit(ProductTenant $pt, string $action, string $detail): void
    {
        SaasAuditLog::create([
            'tenant_id' => $pt->tenant_id,
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
