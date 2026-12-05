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
        return view('saas.plans', ['plans' => Plan::with('entitlements')->orderBy('price_monthly')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'slug' => 'required|string|max:60|unique:central.plans,slug',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'price_monthly' => 'required|integer|min:0',
            'price_yearly' => 'required|integer|min:0',
            'trial_days' => 'required|integer|min:0|max:90',
            'max_outlets' => 'required|integer|min:1',
            'max_users' => 'required|integer|min:1',
            'max_storage_mb' => 'nullable|integer|min:0',
            'max_transactions_monthly' => 'nullable|integer|min:1',
        ]);
        Plan::create($data + ['active' => true]);
        return back()->with('success', 'Plan dibuat.');
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'price_monthly' => 'required|integer|min:0',
            'price_yearly' => 'required|integer|min:0',
            'trial_days' => 'required|integer|min:0|max:90',
            'max_outlets' => 'required|integer|min:1',
            'max_users' => 'required|integer|min:1',
            'max_storage_mb' => 'nullable|integer|min:0',
            'max_transactions_monthly' => 'nullable|integer|min:1',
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
