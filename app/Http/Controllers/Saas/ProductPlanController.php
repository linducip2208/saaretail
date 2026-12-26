<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\SaasAuditLog;
use App\Services\Saas\TenantPlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProductPlanController extends Controller
{
    public function index(TenantPlanService $plans)
    {
        $plans->ensureDefaults();

        return view('saas.product-plans', [
            'productPlans' => ProductPlan::orderBy('product_slug')->orderBy('sort_order')->orderBy('price_monthly')->get(),
            'products' => Product::where('is_tenant_product', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $exists = ProductPlan::where('product_slug', $data['product_slug'])->where('slug', $data['slug'])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'Kode Paket sudah dipakai untuk aplikasi ini.']);
        }
        $plan = ProductPlan::create($data + ['active' => $request->boolean('active', true)]);
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'product_plan.created',
            'detail' => 'Plan aplikasi '.$plan->product_slug.'/'.$plan->slug.' dibuat.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Plan aplikasi dibuat.');
    }

    public function update(Request $request, ProductPlan $productPlan)
    {
        $data = $this->validated($request, $productPlan);
        $exists = ProductPlan::where('product_slug', $productPlan->product_slug)
            ->where('slug', $data['slug'])->where('id', '!=', $productPlan->getKey())->exists();
        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'Kode Paket sudah dipakai untuk aplikasi ini.']);
        }
        $data['product_slug'] = $productPlan->product_slug;
        unset($data['product_slug']);
        $productPlan->update(array_merge($data, ['active' => $request->boolean('active')]));
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'product_plan.updated',
            'detail' => 'Plan aplikasi '.$productPlan->product_slug.'/'.$productPlan->slug.' diperbarui.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Plan aplikasi diperbarui.');
    }

    private function validated(Request $request, ?ProductPlan $existing = null): array
    {
        $data = $request->validate([
            'product_slug' => ($existing ? 'required' : 'required').'|string|max:60|exists:central.saas_products,slug',
            'slug' => 'required|string|max:60',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'price_monthly' => 'required|integer|min:0',
            'price_quarterly' => 'nullable|integer|min:0',
            'price_yearly' => 'nullable|integer|min:0',
            'extra_outlet_price_monthly' => 'nullable|integer|min:0',
            'extra_outlet_price_quarterly' => 'nullable|integer|min:0',
            'extra_outlet_price_yearly' => 'nullable|integer|min:0',
            'included_outlets' => 'required|integer|min:1|max:1000',
            'max_users_per_outlet' => 'nullable|integer|min:1',
            'max_devices_per_outlet' => 'nullable|integer|min:1',
            'max_transactions_monthly' => 'nullable|integer|min:1',
            'max_storage_mb' => 'nullable|integer|min:0',
            'api_quota_monthly' => 'nullable|integer|min:1',
            'overage_transaction_price' => 'nullable|integer|min:0',
            'max_overage_amount' => 'nullable|integer|min:0',
            'soft_limit_percent' => 'nullable|integer|min:1|max:100',
            'trial_days' => 'nullable|integer|min:0|max:90',
            'grace_days' => 'nullable|integer|min:0|max:90',
            'features' => 'nullable|string|max:4000',
            'sort_order' => 'nullable|integer|min:0|max:1000',
            'active' => 'nullable|boolean',
        ], [], [
            'slug' => 'Kode Paket',
            'product_slug' => 'Aplikasi',
            'name' => 'Nama Paket',
        ]);
        $data['product_slug'] = strtolower(trim($data['product_slug']));
        $data['slug'] = strtolower(trim($data['slug']));
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{1,48}$/', $data['slug'])) {
            throw ValidationException::withMessages(['slug' => 'Kode Paket hanya huruf kecil/angka/underscore/dash.']);
        }
        $monthlyBase = (int) $data['price_monthly'];
        $monthlyExtra = (int) ($data['extra_outlet_price_monthly'] ?? 0);
        $data['price_quarterly'] = (int) ($data['price_quarterly'] ?? $monthlyBase * 3);
        $data['price_yearly'] = (int) ($data['price_yearly'] ?? $monthlyBase * 10);
        $data['extra_outlet_price_monthly'] = $monthlyExtra;
        $data['extra_outlet_price_quarterly'] = (int) ($data['extra_outlet_price_quarterly'] ?? $monthlyExtra * 3);
        $data['extra_outlet_price_yearly'] = (int) ($data['extra_outlet_price_yearly'] ?? $monthlyExtra * 10);
        $data['trial_days'] = (int) ($data['trial_days'] ?? 14);
        $data['grace_days'] = (int) ($data['grace_days'] ?? 7);
        $data['overage_transaction_price'] = (int) ($data['overage_transaction_price'] ?? 0);
        $data['max_overage_amount'] = isset($data['max_overage_amount']) && $data['max_overage_amount'] !== '' ? (int) $data['max_overage_amount'] : null;
        $data['soft_limit_percent'] = (int) ($data['soft_limit_percent'] ?? 80);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $features = trim((string) ($data['features'] ?? ''));
        $data['features'] = $features === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $features))));
        unset($data['active']);

        return $data;
    }
}
