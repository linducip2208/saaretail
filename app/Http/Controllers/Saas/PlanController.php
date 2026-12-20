<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\FeatureEntitlement;
use App\Models\Saas\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        return view('saas.plans', [
            'plans' => Plan::with('entitlements')->orderBy('price_monthly')->get(),
            'addons' => \App\Models\Saas\PlanAddon::with('plan')->orderBy('name')->get(),
            'products' => \App\Models\Saas\Product::orderBy('sort_order')->get(['slug', 'name']),
        ]);
    }

    public function addonStore(Request $request)
    {
        $data = $request->validate([
            'plan_id' => 'nullable|exists:central.plans,id',
            'code' => 'required|string|max:60|unique:central.plan_addons,code',
            'product_slug' => 'nullable|string|max:60|exists:central.saas_products,slug',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'feature_key' => 'required|string|max:60',
            'limit_value' => 'nullable|string|max:60',
            'price_monthly' => 'required|integer|min:0',
            'price_quarterly' => 'nullable|integer|min:0',
            'price_yearly' => 'nullable|integer|min:0',
        ]);
        $data['code'] = strtolower(trim($data['code']));
        $data['product_slug'] = ! empty($data['product_slug']) ? strtolower(trim($data['product_slug'])) : null;
        $data['price_quarterly'] = $data['price_quarterly'] ?? $data['price_monthly'] * 3;
        $data['price_yearly'] = $data['price_yearly'] ?? $data['price_monthly'] * 12;
        \App\Models\Saas\PlanAddon::create($data + ['active' => true]);

        return back()->with('success', 'Add-on dibuat.');
    }

    public function addonUpdate(Request $request, \App\Models\Saas\PlanAddon $addon)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'plan_id' => 'nullable|exists:central.plans,id',
            'product_slug' => 'nullable|string|max:60|exists:central.saas_products,slug',
            'description' => 'nullable|string|max:1000',
            'feature_key' => 'required|string|max:60',
            'limit_value' => 'nullable|string|max:60',
            'price_monthly' => 'required|integer|min:0',
            'price_quarterly' => 'nullable|integer|min:0',
            'price_yearly' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
        ]);
        $addon->update([
            'name' => $data['name'],
            'plan_id' => $data['plan_id'] ?? null,
            'product_slug' => ! empty($data['product_slug']) ? strtolower(trim($data['product_slug'])) : null,
            'description' => $data['description'] ?? null,
            'feature_key' => $data['feature_key'],
            'limit_value' => $data['limit_value'] ?? null,
            'price_monthly' => $data['price_monthly'],
            'price_quarterly' => $data['price_quarterly'] ?? $addon->price_quarterly,
            'price_yearly' => $data['price_yearly'] ?? $addon->price_yearly,
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Add-on diperbarui.');
    }

    public function addonDestroy(\App\Models\Saas\PlanAddon $addon)
    {
        $addon->delete();

        return back()->with('success', 'Add-on dihapus.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'slug' => 'required|string|max:60|unique:central.plans,slug',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'price_monthly' => 'required|integer|min:0',
            'price_quarterly' => 'nullable|integer|min:0',
            'price_yearly' => 'required|integer|min:0',
            'trial_days' => 'required|integer|min:0|max:90',
            'grace_days' => 'nullable|integer|min:0|max:90',
            'max_outlets' => 'required|integer|min:1',
            'max_users' => 'required|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_storage_mb' => 'nullable|integer|min:0',
            'max_transactions_monthly' => 'nullable|integer|min:1',
            'api_quota_monthly' => 'nullable|integer|min:1',
        ], [], ['slug' => 'Kode Paket', 'name' => 'Nama Paket']);
        $data['price_quarterly'] = $data['price_quarterly'] ?? (int) floor($data['price_monthly'] * 3);
        Plan::create($data + ['active' => true]);
        return back()->with('success', 'Plan dibuat.');
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'price_monthly' => 'required|integer|min:0',
            'price_quarterly' => 'nullable|integer|min:0',
            'price_yearly' => 'required|integer|min:0',
            'trial_days' => 'required|integer|min:0|max:90',
            'grace_days' => 'nullable|integer|min:0|max:90',
            'max_outlets' => 'required|integer|min:1',
            'max_users' => 'required|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_storage_mb' => 'nullable|integer|min:0',
            'max_transactions_monthly' => 'nullable|integer|min:1',
            'api_quota_monthly' => 'nullable|integer|min:1',
            'active' => 'nullable|boolean',
            'entitlements' => 'nullable|array',
            'entitlements.*' => 'string|max:60',
        ]);
        $plan->update(array_merge(collect($data)->except(['entitlements', 'active'])->all(), ['active' => $request->boolean('active')]));
        if ($request->has('entitlements')) {
            $keep = collect($data['entitlements']);
            foreach ($keep as $f) {
                FeatureEntitlement::firstOrCreate(['plan_id' => $plan->getKey(), 'feature_key' => $f], ['enabled' => true]);
            }
            FeatureEntitlement::where('plan_id', $plan->getKey())->whereNotIn('feature_key', $keep)->delete();
        }
        return back()->with('success', 'Plan diperbarui.');
    }
}
