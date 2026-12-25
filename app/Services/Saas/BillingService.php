<?php

namespace App\Services\Saas;

use App\Models\Saas\BillingCoupon;
use App\Models\Saas\BillingCreditNote;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Billing engine: invoice + kupon + pajak + pembayaran + refund/credit note.
 * Semua perubahan status finansial lewat transaksi & tercatat audit.
 */
class BillingService
{
    public function __construct(
        private NotificationService $notifications,
        private ResellerService $resellers,
    ) {}

    public function createInvoice(
        Subscription $sub,
        int $amount,
        int $dueDays = 7,
        ?string $couponCode = null,
        int $taxPercent = 0,
        ?string $notes = null,
        string $provider = 'manual',
        ?int $actorId = null,
        ?string $periodKey = null,
        string $purpose = 'subscription',
        ?int $targetPlanId = null,
        ?string $targetBillingCycle = null
    ): SubscriptionInvoice {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Nominal invoice minimal 1.']);
        }
        $coupon = null;
        if ($couponCode !== null && trim($couponCode) !== '') {
            $coupon = BillingCoupon::whereRaw('UPPER(code) = ?', [strtoupper(trim($couponCode))])->first();
            if (! $coupon || ! $coupon->isUsable()) {
                throw ValidationException::withMessages(['coupon_code' => 'Kupon tidak valid atau sudah kedaluwarsa.']);
            }
        }
        $discount = $coupon ? $coupon->discountFor($amount) : 0;
        $taxable = max(0, $amount - $discount);
        $tax = (int) floor($taxable * min(100, max(0, $taxPercent)) / 100);
        $total = max(1, $taxable + $tax);

        $invoice = DB::connection('central')->transaction(function () use ($sub, $amount, $dueDays, $coupon, $discount, $tax, $total, $notes, $provider, $actorId, $periodKey, $purpose, $targetPlanId, $targetBillingCycle) {
            $invoice = SubscriptionInvoice::create([
                'subscription_id' => $sub->getKey(),
                'number' => 'INV-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'period_key' => $periodKey,
                'purpose' => $purpose,
                'target_plan_id' => $targetPlanId,
                'target_billing_cycle' => $targetBillingCycle,
                'amount' => $total,
                'subtotal' => $amount,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'coupon_code' => $coupon?->code,
                'notes' => $notes,
                'status' => 'pending',
                'due_at' => now()->addDays(max(1, $dueDays)),
            ]);
            SubscriptionPayment::create([
                'subscription_invoice_id' => $invoice->getKey(),
                'provider_code' => $provider,
                'amount' => $total,
                'status' => 'pending',
            ]);
            if ($coupon) {
                $coupon->increment('used_count');
            }
            SaasAuditLog::create([
                'tenant_id' => $sub->tenant_id,
                'saas_user_id' => $actorId,
                'action' => 'billing.invoice_created',
                'detail' => 'Invoice '.$invoice->number.' Rp'.number_format($total).($coupon ? ' (kupon '.$coupon->code.')' : ''),
            ]);

            return $invoice;
        });

        // Prepaid wallet: bila saldo tenant cukup, invoice langsung lunas.
        if ($invoice->status === 'pending') {
            $paidByWallet = app(\App\Services\Saas\WalletService::class)->tryPayInvoice($invoice, $actorId);
            if ($paidByWallet) {
                $invoice = $invoice->fresh();
            }
        }

        $this->notifications->dispatch('invoice.created', [
            'tenant' => Tenant::find($sub->tenant_id),
            'title' => 'Invoice baru '.$invoice->number,
            'body' => 'Invoice sebesar Rp'.number_format($invoice->amount).' jatuh tempo '.$invoice->due_at?->toDateString().'.',
            'payload' => ['invoice_id' => $invoice->getKey(), 'amount' => $invoice->amount],
        ]);

        return $invoice;
    }

    public function verifyPayment(SubscriptionPayment $payment, ?int $actorId = null): SubscriptionInvoice
    {
        $invoice = DB::connection('central')->transaction(function () use ($payment, $actorId) {
            $payment = SubscriptionPayment::findOrFail($payment->getKey());
            if ($payment->status === 'verified') {
                return SubscriptionInvoice::findOrFail($payment->subscription_invoice_id);
            }
            $payment->update(['status' => 'verified', 'verified_at' => now()]);
            $invoice = SubscriptionInvoice::findOrFail($payment->subscription_invoice_id);
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);
            $sub = Subscription::findOrFail($invoice->subscription_id);
            $ends = match ($sub->billing_cycle) {
                'yearly' => now()->addYear(),
                'quarterly' => now()->addMonths(3),
                default => now()->addMonth(),
            };
            $sub->update(['status' => 'active', 'current_period_ends_at' => $ends, 'grace_ends_at' => null]);
            Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'active']);
            SaasAuditLog::create([
                'tenant_id' => $sub->tenant_id,
                'saas_user_id' => $actorId,
                'action' => 'billing.payment_verified',
                'detail' => 'Invoice '.$invoice->number.' lunas.',
            ]);
            $this->resellers->commissionForInvoice($invoice);
            if ($invoice->purpose === 'plan_checkout' && $invoice->target_plan_id) {
                app(SubscriptionService::class)->activateCheckout($invoice, $actorId);
            }

            return $invoice;
        });

        $this->notifications->dispatch('payment.received', [
            'tenant' => Tenant::find($invoice->subscription?->tenant_id),
            'title' => 'Pembayaran diterima',
            'body' => 'Pembayaran invoice '.$invoice->number.' sebesar Rp'.number_format($invoice->amount).' telah terverifikasi.',
            'payload' => ['invoice_id' => $invoice->getKey(), 'payment_id' => $payment->getKey()],
        ]);

        return $invoice;
    }

    public function refundPayment(SubscriptionPayment $payment, int $amount, string $reason = '', ?int $actorId = null): BillingCreditNote
    {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Nominal refund minimal 1.']);
        }
        return DB::connection('central')->transaction(function () use ($payment, $amount, $reason, $actorId) {
            $payment = SubscriptionPayment::findOrFail($payment->getKey());
            $remaining = (int) $payment->amount - (int) $payment->refunded_amount;
            if ($amount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'Nominal refund melebihi sisa pembayaran ('.$remaining.').']);
            }
            $invoice = SubscriptionInvoice::findOrFail($payment->subscription_invoice_id);
            $newRefunded = (int) $payment->refunded_amount + $amount;
            $payment->update([
                'refunded_amount' => $newRefunded,
                'refunded_at' => now(),
                'status' => $newRefunded >= (int) $payment->amount ? 'refunded' : 'partially_refunded',
            ]);
            $note = BillingCreditNote::create([
                'tenant_id' => $invoice->subscription->tenant_id,
                'subscription_invoice_id' => $invoice->getKey(),
                'number' => 'CN-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'amount' => $amount,
                'reason' => $reason ?: null,
                'status' => 'issued',
                'issued_by_saas_user_id' => $actorId,
            ]);
            SaasAuditLog::create([
                'tenant_id' => $invoice->subscription->tenant_id,
                'saas_user_id' => $actorId,
                'action' => 'billing.refund_issued',
                'detail' => 'Credit note '.$note->number.' Rp'.number_format($amount).' untuk invoice '.$invoice->number,
            ]);
            $this->notifications->dispatch('billing.refunded', [
                'tenant' => Tenant::find($invoice->subscription->tenant_id),
                'title' => 'Refund diproses',
                'body' => 'Credit note '.$note->number.' sebesar Rp'.number_format($amount).' telah diterbitkan.',
                'payload' => ['credit_note_id' => $note->getKey(), 'invoice_id' => $invoice->getKey()],
            ]);

            return $note;
        });
    }
}
