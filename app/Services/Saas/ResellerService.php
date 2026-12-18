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
        if ($reseller) {
            $tenant->update(['reseller_id' => $reseller->getKey()]);
        }

        return $reseller;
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
        $existing = ResellerCommission::where('subscription_invoice_id', $invoice->getKey())->first();
        if ($existing) {
            return $existing;
        }
        $rate = (float) $reseller->commission_percent;
        $amount = (int) floor(((int) $invoice->amount) * $rate / 100);

        return ResellerCommission::create([
            'reseller_id' => $reseller->getKey(),
            'tenant_id' => $tenant->getKey(),
            'subscription_invoice_id' => $invoice->getKey(),
            'amount' => $amount,
            'rate' => $rate,
            'status' => 'pending',
        ]);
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
}
