<?php

namespace App\Services\Saas;

use App\Models\Saas\Plan;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Semua pemeriksaan entitlement terpusat di sini.
 * Dilarang hardcode limit plan di controller / view.
 */
class EntitlementService
{
    public function planOf(Tenant $tenant): ?Plan
    {
        $sub = $tenant->activeSubscription ?? Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])->latest()->first();
        return $sub?->plan;
    }

    public function limit(Tenant $tenant, string $key, mixed $default = null): mixed
    {
        $plan = $this->planOf($tenant);
        if (! $plan) {
            return $default ?? config('saas.defaults.'.$key);
        }
        if (in_array($key, ['max_outlets', 'max_users', 'max_storage_mb', 'max_transactions_monthly'], true)) {
            return $plan->{$key} ?? $default;
        }
        $ent = $plan->entitlements()->where('feature_key', $key)->first();
        if (! $ent || ! $ent->enabled) {
            return $default;
        }
        return $ent->limit_value ?? true;
    }

    public function canAddOutlet(Tenant $tenant, int $currentCount): bool
    {
        $max = (int) $this->limit($tenant, 'max_outlets', config('saas.defaults.max_outlets'));
        return $currentCount < $max;
    }

    public function canAddUser(Tenant $tenant, int $currentCount): bool
    {
        $max = (int) $this->limit($tenant, 'max_users', config('saas.defaults.max_users'));
        return $currentCount < $max;
    }

    public function subscriptionActive(Tenant $tenant): bool
    {
        $sub = $tenant->activeSubscription;
        if (! $sub) {
            return false;
        }
        if ($sub->status === 'trial' && $sub->trial_ends_at && $sub->trial_ends_at->isPast()) {
            return false;
        }
        if (in_array($sub->status, ['suspended', 'cancelled'], true)) {
            return false;
        }
        if ($sub->status === 'past_due' && $sub->grace_ends_at && $sub->grace_ends_at->isPast()) {
            return false;
        }
        return true;
    }
}
