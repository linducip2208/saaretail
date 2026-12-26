<?php

namespace App\Services\Saas;

use App\Models\Saas\Reseller;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;

/**
 * Reseller & referral attribution: kode reseller saat registrasi
 * (kolom `ref`/`reseller_code`) + komisi otomatis saat invoice lunas.
 */
class ResellerService
{
    public function findByCode(?string $code): ?Reseller
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return null;
        }

        return Reseller::whereRaw('UPPER(code) = ?', [$code])->where('active', true)->first();
    }

    public function attribute(Tenant $tenant, ?string $code): ?Reseller
    {
        $reseller = $this->findByCode($code);
        if (! $reseller) {
            return null;
        }
        if (! $this->canAcceptTenant($reseller, $tenant)) {
            return null;
        }
        $tenant->update(['reseller_id' => $reseller->getKey()]);

        return $reseller;
    }

    /** Sisa kuota tenant reseller (null = tanpa batas). */
    public function remainingTenantQuota(Reseller $reseller): ?int
    {
        $quota = $reseller->tenant_quota;
        if ($quota === null) {
            return null;
        }
        $used = Tenant::where('reseller_id', $reseller->getKey())->count();
        if ($reseller->getKey() && $used === 0) {
            $used = $reseller->tenants()->count();
        }

        return max(0, (int) $quota - $used);
    }

    public function canAcceptTenant(Reseller $reseller, ?Tenant $existingTenant = null): bool
    {
        if ($reseller->tenant_quota === null) {
            return true;
        }
        if ($existingTenant && (int) $existingTenant->reseller_id === (int) $reseller->getKey()) {
            return true;
        }
        $used = Tenant::where('reseller_id', $reseller->getKey())->count();

        return $used < (int) $reseller->tenant_quota;
    }

    public function commissionForInvoice(SubscriptionInvoice $invoice): ?ResellerCommission
    {
        $sub = $invoice->subscription;
        if (! $sub) {
            return null;
        }
        $tenant = Tenant::find($sub->tenant_id);
        if (! $tenant || ! $tenant->reseller_id) {
            return null;
        }
        $reseller = Reseller::find($tenant->reseller_id);
        if (! $reseller || ! $reseller->active) {
            return null;
        }
        $existing = ResellerCommission::where('subscription_invoice_id', $invoice->getKey())
            ->where('reseller_id', $reseller->getKey())->first();
        if ($existing) {
            return $existing;
        }
        $rate = (float) $reseller->commission_percent;
        $amount = (int) floor(((int) $invoice->amount) * $rate / 100);

        $commission = ResellerCommission::create([
            'reseller_id' => $reseller->getKey(),
            'tenant_id' => $tenant->getKey(),
            'subscription_invoice_id' => $invoice->getKey(),
            'amount' => $amount,
            'rate' => $rate,
            'status' => 'pending',
        ]);

        // Multi-tier: komisi overriding untuk parent reseller (upliner).
        if ($reseller->parent_reseller_id) {
            $parent = Reseller::find($reseller->parent_reseller_id);
            $parentRate = (float) ($reseller->parent_commission_percent ?? 0);
            if ($parent && $parent->active && $parent->getKey() !== $reseller->getKey() && $parentRate > 0) {
                $already = ResellerCommission::where('subscription_invoice_id', $invoice->getKey())
                    ->where('reseller_id', $parent->getKey())->exists();
                if (! $already) {
                    ResellerCommission::create([
                        'reseller_id' => $parent->getKey(),
                        'tenant_id' => $tenant->getKey(),
                        'subscription_invoice_id' => $invoice->getKey(),
                        'amount' => (int) floor(((int) $invoice->amount) * $parentRate / 100),
                        'rate' => $parentRate,
                        'status' => 'pending',
                    ]);
                }
            }
        }

        return $commission;
    }

    public function approve(ResellerCommission $commission): ResellerCommission
    {
        if ($commission->status === 'pending') {
            $commission->update(['status' => 'approved', 'approved_at' => now()]);
        }

        return $commission->fresh();
    }

    public function markPaid(ResellerCommission $commission): ResellerCommission
    {
        if ($commission->status !== 'paid') {
            $commission->update(['status' => 'paid', 'paid_at' => now()]);
        }

        return $commission->fresh();
    }

    /**
     * Batch payout: kumpulkan semua komisi approved per reseller, buat satu
     * payout, dan tandai komisi paid.
     *
     * @return array{payouts:int,commissions:int,total:int}
     */
    public function autoPayoutApproved(?int $actorId = null): array
    {
        $stats = ['payouts' => 0, 'commissions' => 0, 'total' => 0];
        $commissions = ResellerCommission::where('status', 'approved')->orderBy('reseller_id')->orderBy('id')->get();
        foreach ($commissions->groupBy('reseller_id') as $resellerId => $group) {
            $reseller = Reseller::find($resellerId);
            if (! $reseller) {
                continue;
            }
            $total = (int) $group->sum('amount');
            if ($total < 1) {
                continue;
            }
            \Illuminate\Support\Facades\DB::connection('central')->transaction(function () use ($group, $reseller, $total, $actorId, &$stats) {
                \App\Models\Saas\ResellerPayout::create([
                    'reseller_id' => $reseller->getKey(),
                    'amount' => $total,
                    'method' => 'auto_payout',
                    'reference' => 'AUTO-'.now()->format('YmdHis'),
                    'notes' => 'Payout otomatis '.$group->count().' komisi approved ('.$group->pluck('id')->implode(',').').',
                    'paid_at' => now(),
                ]);
                ResellerCommission::whereIn('id', $group->pluck('id')->all())
                    ->update(['status' => 'paid', 'paid_at' => now()]);
                \App\Models\Saas\SaasAuditLog::create([
                    'saas_user_id' => $actorId,
                    'action' => 'reseller.auto_payout',
                    'detail' => 'Auto payout Rp'.number_format($total).' untuk '.$reseller->code.' ('.$group->count().' komisi).',
                    'ip' => request()->ip(),
                ]);
                $stats['payouts']++;
                $stats['commissions'] += $group->count();
                $stats['total'] += $total;
            });
        }

        return $stats;
    }
}
