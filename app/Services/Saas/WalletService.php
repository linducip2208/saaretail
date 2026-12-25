<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantWallet;
use App\Models\Saas\TenantWalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Prepaid wallet per tenant. Saldo dapat dipakai otomatis untuk melunasi
 * invoice langganan (pembayaran provider=wallet) dan dicatat sebagai ledger.
 */
class WalletService
{
    public function wallet(Tenant $tenant): TenantWallet
    {
        return TenantWallet::firstOrCreate(['tenant_id' => $tenant->getKey()], ['balance' => 0]);
    }

    public function balance(Tenant $tenant): int
    {
        return (int) $this->wallet($tenant)->balance;
    }

    public function credit(Tenant $tenant, int $amount, string $type = 'topup', ?string $note = null, ?int $actorId = null, ?string $reference = null): TenantWalletTransaction
    {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Nominal top-up minimal Rp1.']);
        }

        return DB::connection('central')->transaction(function () use ($tenant, $amount, $type, $note, $actorId, $reference) {
            $wallet = TenantWallet::where('tenant_id', $tenant->getKey())->lockForUpdate()->first()
                ?? TenantWallet::create(['tenant_id' => $tenant->getKey(), 'balance' => 0]);
            $newBalance = (int) $wallet->balance + $amount;
            $wallet->update(['balance' => $newBalance]);
            $trx = TenantWalletTransaction::create([
                'tenant_id' => $tenant->getKey(),
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference' => $reference,
                'note' => $note,
                'created_by_saas_user_id' => $actorId,
            ]);
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(),
                'saas_user_id' => $actorId,
                'action' => 'wallet.credited',
                'detail' => 'Saldo wallet +Rp'.number_format($amount).' ('.$type.'). Saldo Rp'.number_format($newBalance).'.',
            ]);

            return $trx;
        });
    }

    public function debit(Tenant $tenant, int $amount, string $type = 'payment', ?string $note = null, ?int $actorId = null, ?string $reference = null): TenantWalletTransaction
    {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Nominal debit minimal Rp1.']);
        }

        return DB::connection('central')->transaction(function () use ($tenant, $amount, $type, $note, $actorId, $reference) {
            $wallet = TenantWallet::where('tenant_id', $tenant->getKey())->lockForUpdate()->first();
            if (! $wallet || (int) $wallet->balance < $amount) {
                throw ValidationException::withMessages(['wallet' => 'Saldo wallet tidak cukup.']);
            }
            $newBalance = (int) $wallet->balance - $amount;
            $wallet->update(['balance' => $newBalance]);
            $trx = TenantWalletTransaction::create([
                'tenant_id' => $tenant->getKey(),
                'type' => $type,
                'amount' => -$amount,
                'balance_after' => $newBalance,
                'reference' => $reference,
                'note' => $note,
                'created_by_saas_user_id' => $actorId,
            ]);
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(),
                'saas_user_id' => $actorId,
                'action' => 'wallet.debited',
                'detail' => 'Saldo wallet -Rp'.number_format($amount).' ('.$type.'). Saldo Rp'.number_format($newBalance).'.',
            ]);

            return $trx;
        });
    }

    /**
     * Coba lunasi invoice pending memakai saldo wallet. Mengembalikan true jika
     * invoice berhasil dibayar penuh dari wallet.
     */
    public function tryPayInvoice(SubscriptionInvoice $invoice, ?int $actorId = null): bool
    {
        if ($invoice->status === 'paid') {
            return false;
        }
        $sub = $invoice->subscription;
        $tenant = $sub ? Tenant::find($sub->tenant_id) : null;
        if (! $tenant) {
            return false;
        }
        $amount = (int) $invoice->amount;
        if ($amount < 1 || $this->balance($tenant) < $amount) {
            return false;
        }
        $this->debit($tenant, $amount, 'payment', 'Pembayaran invoice '.$invoice->number, $actorId, $invoice->number);
        $payment = SubscriptionPayment::create([
            'subscription_invoice_id' => $invoice->getKey(),
            'provider_code' => 'wallet',
            'reference' => 'WALLET-'.$invoice->number,
            'amount' => $amount,
            'currency' => $invoice->currency ?: 'IDR',
            'status' => 'pending',
        ]);
        app(BillingService::class)->verifyPayment($payment, $actorId);

        return true;
    }
}
