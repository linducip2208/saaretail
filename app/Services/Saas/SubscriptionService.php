<?php

namespace App\Services\Saas;

use App\Models\Saas\BillingCreditNote;
use App\Models\Saas\Plan;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Subscription engine: ganti plan dengan kebijakan prorasi sederhana,
 * perpanjangan, pembatalan, dan transisi status oleh scheduler.
 */
class SubscriptionService
{
    public function __construct(private BillingService $billing) {}

    public function priceFor(Plan $plan, string $cycle): int
    {
        return (int) match ($cycle) {
            'yearly' => $plan->price_yearly ?: $plan->price_monthly * 12,
            'quarterly' => ($plan->price_quarterly ?? 0) ?: $plan->price_monthly * 3,
            default => $plan->price_monthly,
        };
    }

    public function periodDays(string $cycle): int
    {
        return match ($cycle) {
            'yearly' => 365,
            'quarterly' => 90,
            default => 30,
        };
    }

    public function periodEnds(string $cycle): \Illuminate\Support\Carbon
    {
        return match ($cycle) {
            'yearly' => now()->addYear(),
            'quarterly' => now()->addMonths(3),
            default => now()->addMonth(),
        };
    }

    /**
     * Ganti plan tenant. Bila langganan lama berbayar & masih berjalan,
     * nilai sisa dihitung sebagai kredit prorasi; selisih positif menjadi
     * invoice, selisih negatif menjadi credit note.
     *
     * @return array{subscription: Subscription, proration_credit: int, invoice: mixed, credit_note: mixed}
     */
    public function prorationCredit(Tenant $tenant): int
    {
        if (! config('saas.proration_enabled', true)) {
            return 0;
        }
        $old = Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])->latest('id')->first();
        if (! $old || $old->status !== 'active' || ! $old->current_period_ends_at || ! $old->current_period_ends_at->isFuture()) {
            return 0;
        }
        $oldPlan = $old->plan;
        $oldPrice = $oldPlan ? $this->priceFor($oldPlan, $old->billing_cycle) : 0;
        $periodDays = max(1, $this->periodDays($old->billing_cycle));
        $remaining = min($periodDays, max(0, (int) now()->diffInDays($old->current_period_ends_at, false)));

        return (int) floor($oldPrice * $remaining / $periodDays);
    }

    /**
     * Marketplace checkout: buat invoice tagihan untuk pindah/renew plan.
     * Plan baru baru aktif setelah invoice lunas (via verifikasi admin/webhook).
     * Bila kredit prorasi >= harga baru, plan langsung dipindah + credit note.
     */
    public function createCheckoutInvoice(Tenant $tenant, Plan $plan, string $cycle = 'monthly', ?int $actorId = null, string $note = ''): array
    {
        $sub = Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])->latest('id')->first();
        if (! $sub) {
            throw \Illuminate\Validation\ValidationException::withMessages(['subscription' => 'Tenant belum memiliki langganan aktif.']);
        }
        $credit = $this->prorationCredit($tenant);
        $newPrice = $this->priceFor($plan, $cycle);
        $net = $newPrice - $credit;
        if ($net <= 0) {
            $result = $this->changePlan($tenant, $plan, $cycle, $actorId, $note ?: 'Checkout dengan kredit prorasi penuh');

            return ['invoice' => null, 'result' => $result];
        }
        $invoice = $this->billing->createInvoice(
            $sub, $net, 7, null, 0,
            'Checkout plan '.$plan->name.' ('.$cycle.'). '.$note,
            'manual', $actorId, null, 'plan_checkout', $plan->getKey(), $cycle
        );

        return ['invoice' => $invoice, 'result' => null];
    }

    /** Aktifkan plan dari invoice checkout yang sudah lunas (tanpa membuat invoice baru). */
    public function activateCheckout(\App\Models\Saas\SubscriptionInvoice $invoice, ?int $actorId = null): ?Subscription
    {
        $plan = Plan::find($invoice->target_plan_id);
        $old = Subscription::find($invoice->subscription_id);
        if (! $plan || ! $old) {
            return null;
        }
        $tenant = Tenant::find($old->tenant_id);
        if (! $tenant) {
            return null;
        }
        $cycle = $invoice->target_billing_cycle ?: 'monthly';
        Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $new = Subscription::create([
            'tenant_id' => $tenant->getKey(),
            'plan_id' => $plan->getKey(),
            'billing_cycle' => $cycle,
            'status' => 'active',
            'current_period_ends_at' => $this->periodEnds($cycle),
        ]);
        $tenant->update(['subscription_status' => 'active']);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(),
            'saas_user_id' => $actorId,
            'action' => 'subscription.checkout_activated',
            'detail' => 'Checkout invoice '.$invoice->number.' mengaktifkan plan '.$plan->name.' ('.$cycle.').',
        ]);

        return $new;
    }

    public function scheduleChange(Tenant $tenant, Plan $plan, string $cycle, \DateTimeInterface $effectiveAt, ?int $actorId = null): ?Subscription
    {
        $sub = Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])->latest('id')->first();
        if (! $sub) {
            return null;
        }
        $sub->update([
            'scheduled_plan_id' => $plan->getKey(),
            'scheduled_billing_cycle' => $cycle,
            'scheduled_at' => $effectiveAt,
        ]);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(),
            'saas_user_id' => $actorId,
            'action' => 'subscription.scheduled',
            'detail' => 'Perubahan terjadwal ke '.$plan->name.' ('.$cycle.') pada '.$effectiveAt->format('Y-m-d H:i').'.',
        ]);

        return $sub->fresh();
    }

    public function applyScheduled(): int
    {
        $count = 0;
        $subs = Subscription::with('scheduledPlan')->whereIn('status', ['trial', 'active', 'past_due'])
            ->whereNotNull('scheduled_plan_id')->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())->get();
        foreach ($subs as $sub) {
            $tenant = Tenant::find($sub->tenant_id);
            $plan = $sub->scheduledPlan;
            if (! $tenant || ! $plan) {
                continue;
            }
            $this->changePlan($tenant, $plan, $sub->scheduled_billing_cycle ?: 'monthly', null, 'Scheduled plan change');
            $count++;
        }

        return $count;
    }

    /** Generate invoice perpanjangan otomatis H-3 sebelum periode berakhir (idempoten). */
    public function recurringInvoices(): int
    {
        $count = 0;
        $subs = Subscription::with('plan')->where('status', 'active')->where('auto_renew', true)
            ->whereNotNull('current_period_ends_at')
            ->whereBetween('current_period_ends_at', [now(), now()->addDays(3)])->get();
        foreach ($subs as $sub) {
            $plan = $sub->plan;
            if (! $plan) {
                continue;
            }
            $periodKey = $sub->getKey().':'.$sub->current_period_ends_at->format('Y-m-d').':'.$sub->billing_cycle;
            if (\App\Models\Saas\SubscriptionInvoice::where('subscription_id', $sub->getKey())
                ->where('period_key', $periodKey)->exists()) {
                continue;
            }
            $amount = $this->priceFor($plan, $sub->billing_cycle);
            $dueDays = max(1, (int) now()->diffInDays($sub->current_period_ends_at, false) + (int) ($plan->grace_days ?? 7));
            $this->billing->createInvoice(
                $sub, $amount, $dueDays, null, 0,
                'Perpanjangan otomatis periode s.d. '.$sub->current_period_ends_at->toDateString(),
                'manual', null, $periodKey, 'renewal'
            );
            $count++;
        }

        return $count;
    }

    /** Pengingat pembayaran untuk langganan past_due (maks 1x per hari per langganan). */
    public function dunning(?NotificationService $notifications = null): int
    {
        $notifications ??= app(NotificationService::class);
        $count = 0;
        $subs = Subscription::where('status', 'past_due')
            ->where(fn ($q) => $q->whereNull('last_dunning_at')->orWhere('last_dunning_at', '<', now()->startOfDay()))
            ->get();
        foreach ($subs as $sub) {
            $sub->update([
                'dunning_attempts' => (int) $sub->dunning_attempts + 1,
                'last_dunning_at' => now(),
            ]);
            $invoice = \App\Models\Saas\SubscriptionInvoice::where('subscription_id', $sub->getKey())
                ->where('status', 'pending')->latest('id')->first();
            $notifications->dispatch('payment.reminder', [
                'tenant' => Tenant::find($sub->tenant_id),
                'title' => 'Pengingat pembayaran langganan',
                'body' => 'Pembayaran tertunda'.($invoice ? ' untuk invoice '.$invoice->number.' (Rp'.number_format($invoice->amount).')' : '').'. Masa tenggang berakhir '.($sub->grace_ends_at?->toDateString() ?? '-').'.',
                'payload' => ['subscription_id' => $sub->getKey(), 'invoice_id' => $invoice?->getKey(), 'attempt' => $sub->dunning_attempts],
            ]);
            $count++;
        }

        return $count;
    }

    public function changePlan(Tenant $tenant, Plan $plan, string $cycle = 'monthly', ?int $actorId = null, string $note = ''): array
    {
        return DB::connection('central')->transaction(function () use ($tenant, $plan, $cycle, $actorId, $note) {
            $old = Subscription::where('tenant_id', $tenant->getKey())
                ->whereIn('status', ['trial', 'active', 'past_due'])
                ->latest('id')->first();
            $credit = $this->prorationCredit($tenant);
            if ($old) {
                $old->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }
            $new = Subscription::create([
                'tenant_id' => $tenant->getKey(),
                'plan_id' => $plan->getKey(),
                'billing_cycle' => $cycle,
                'status' => 'active',
                'current_period_ends_at' => $this->periodEnds($cycle),
            ]);
            $tenant->update(['subscription_status' => 'active']);
            $newPrice = $this->priceFor($plan, $cycle);
            $net = $newPrice - $credit;
            $invoice = null;
            $creditNote = null;
            if ($old && $old->status === 'cancelled' && $credit > 0) {
                if ($net > 0) {
                    $invoice = $this->billing->createInvoice(
                        $new, $net, 7, null, 0,
                        'Prorasi ganti plan ke '.$plan->name.' (kredit Rp'.number_format($credit).'). '.$note,
                        'manual', $actorId
                    );
                } elseif ($net < 0) {
                    $creditNote = BillingCreditNote::create([
                        'tenant_id' => $tenant->getKey(),
                        'number' => 'CN-'.now()->format('Ymd').'-'.strtoupper(\Illuminate\Support\Str::random(6)),
                        'amount' => abs($net),
                        'reason' => 'Prorasi downgrade ke '.$plan->name.'. '.$note,
                        'status' => 'issued',
                        'issued_by_saas_user_id' => $actorId,
                    ]);
                }
            }
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(),
                'saas_user_id' => $actorId,
                'action' => 'subscription.changed',
                'detail' => "Plan {$plan->name} ({$cycle}); kredit prorasi Rp".number_format($credit).'.',
            ]);

            return [
                'subscription' => $new,
                'proration_credit' => $credit,
                'invoice' => $invoice,
                'credit_note' => $creditNote,
            ];
        });
    }

    public function cancel(Tenant $tenant, ?int $actorId = null, string $reason = ''): ?Subscription
    {
        $sub = Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])->latest('id')->first();
        if (! $sub) {
            return null;
        }
        $sub->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $tenant->update(['subscription_status' => 'cancelled']);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(),
            'saas_user_id' => $actorId,
            'action' => 'subscription.cancelled',
            'detail' => $reason ?: 'Langganan dibatalkan.',
        ]);

        return $sub->fresh();
    }

    /**
     * Scheduler lifecycle: trial habis -> expired; periode habis -> past_due
     * + grace; grace habis -> expired. Tidak menghapus data tenant.
     *
     * @return array{trial_reminders:int, past_due:int, expired:int}
     */
    public function processLifecycle(?NotificationService $notifications = null): array
    {
        $stats = ['trial_reminders' => 0, 'past_due' => 0, 'expired' => 0];
        $notifications ??= app(NotificationService::class);

        // Pengingat trial berakhir dalam <= 3 hari.
        foreach (Subscription::with('plan')->where('status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->whereBetween('trial_ends_at', [now(), now()->addDays(3)])->get() as $sub) {
            $stats['trial_reminders']++;
            $notifications->dispatch('trial.ending', [
                'tenant' => Tenant::find($sub->tenant_id),
                'title' => 'Trial berakhir dalam '.max(0, (int) now()->diffInDays($sub->trial_ends_at)).' hari',
                'body' => 'Perpanjang langganan agar akses tenant tidak terhenti.',
                'payload' => ['subscription_id' => $sub->getKey()],
            ]);
        }

        // Trial lewat masa berlaku.
        foreach (Subscription::where('status', 'trial')->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())->get() as $sub) {
            $sub->update(['status' => 'expired']);
            Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'expired']);
            $stats['expired']++;
            $notifications->dispatch('subscription.expired', [
                'tenant' => Tenant::find($sub->tenant_id),
                'title' => 'Masa trial berakhir',
                'body' => 'Langganan tenant berstatus expired. Data tenant tetap aman.',
                'payload' => ['subscription_id' => $sub->getKey()],
            ]);
        }

        // Langganan aktif lewat periode -> past_due + grace.
        foreach (Subscription::with('plan')->where('status', 'active')
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<', now())->get() as $sub) {
            $graceDays = (int) ($sub->plan?->grace_days ?? 7);
            $sub->update(['status' => 'past_due', 'grace_ends_at' => now()->addDays($graceDays)]);
            Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'past_due']);
            $stats['past_due']++;
            $notifications->dispatch('subscription.past_due', [
                'tenant' => Tenant::find($sub->tenant_id),
                'title' => 'Pembayaran langganan tertunda',
                'body' => 'Masa tenggang '.$graceDays.' hari berlaku sampai '.$sub->fresh()->grace_ends_at?->toDateString().'.',
                'payload' => ['subscription_id' => $sub->getKey()],
            ]);
        }

        // past_due lewat grace -> expired.
        foreach (Subscription::where('status', 'past_due')
            ->whereNotNull('grace_ends_at')->where('grace_ends_at', '<', now())->get() as $sub) {
            $sub->update(['status' => 'expired']);
            Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'expired']);
            $stats['expired']++;
            $notifications->dispatch('subscription.expired', [
                'tenant' => Tenant::find($sub->tenant_id),
                'title' => 'Langganan kedaluwarsa',
                'body' => 'Masa tenggang berakhir. Perpanjang langganan untuk mengaktifkan kembali akses.',
                'payload' => ['subscription_id' => $sub->getKey()],
            ]);
        }

        return $stats;
    }
}
