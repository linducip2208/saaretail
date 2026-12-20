<?php

namespace App\Services\Saas;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\Saas\EventInbox;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Support\Saas\ProductTenantContext;
use App\Support\Saas\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Jembatan transaksi aplikasi (POS Retail & vertikal) ke Event Bus SAAS CORE.
 *
 * Best-effort & idempoten:
 * - Tidak aktif pada instalasi single-DB tanpa konteks tenant.
 * - Event ID deterministik per sumber transaksi agar retry/model event tidak dobel.
 * - Kegagalan event bus tidak membatalkan transaksi utama; dicatat ke log.
 */
class ProductEventPublisher
{
    public function __construct(private EventBusService $events) {}

    /** Jalankan callback setelah transaksi DB aktif commit (langsung bila tidak ada transaksi). */
    public function afterCommit(callable $callback): void
    {
        // Pada test (RefreshDatabase membungkus tiap test dalam transaksi),
        // jalankan langsung agar event dapat diverifikasi di dalam test.
        if (app()->runningUnitTests() || DB::connection()->transactionLevel() === 0) {
            $callback();

            return;
        }
        try {
            DB::connection()->afterCommit($callback);
        } catch (\Throwable) {
            $callback();
        }
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    public function emit(
        string $eventType,
        array $payload,
        string $productSlug = 'pos-retail',
        ?string $eventKey = null,
        ?Tenant $tenant = null,
        ?ProductTenant $productTenant = null
    ): ?EventInbox {
        $tenant ??= TenantContext::get() ?? ProductTenantContext::get()?->tenant;
        if (! $tenant) {
            return null;
        }

        try {
            if (! Schema::connection('central')->hasTable('event_inbox')
                || ! Schema::connection('central')->hasTable('financial_entries')
                || ! Schema::connection('central')->hasTable('event_outbox')) {
                return null;
            }

            $product = Product::where('slug', $productSlug)->first();
            if (! $product) {
                return null;
            }
            $pt = $productTenant
                ?? ProductTenant::where('tenant_id', $tenant->getKey())
                    ->where('product_id', $product->getKey())->first();

            $eventId = $eventKey
                ? 'auto:'.sha1($tenant->getKey().'|'.$productSlug.'|'.$eventType.'|'.$eventKey)
                : null;

            $payload += [
                'currency' => 'IDR',
                'occurred_at' => now()->toDateTimeString(),
            ];

            $result = $this->events->ingest($eventType, $payload, [
                'company_tenant_id' => $tenant->getKey(),
                'product_tenant_id' => $pt?->getKey(),
                'product_id' => $product->getKey(),
            ], $eventId);

            return $result['inbox'];
        } catch (\Throwable $e) {
            Log::warning('Product event emit gagal: '.$eventType, [
                'product' => $productSlug,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    // ───────────────────────── POS Retail legacy host ─────────────────────────

    public function publishOrderSaleAfterCommit(int $orderId): void
    {
        $this->afterCommit(fn () => $this->emitOrderSale($orderId));
    }

    public function emitOrderSale(int $orderId): ?EventInbox
    {
        $order = Order::withoutGlobalScopes()->with(['orderItems.product', 'payments'])->find($orderId);
        if (! $order || $order->order_status !== 'completed') {
            return null;
        }
        $cogs = 0.0;
        foreach ($order->orderItems as $item) {
            $cogs += (float) $item->quantity * (float) ($item->product?->cost_price ?? 0);
        }
        $paid = (float) $order->payments
            ->whereIn('status', ['success', 'confirmed', 'completed'])
            ->sum('amount');
        $cashCollected = $paid + (float) ($order->deposit_amount ?? 0);
        $gross = (float) $order->subtotal;
        $discount = (float) ($order->discount_amount ?? 0);

        return $this->emit('sale.completed', [
            'order_id' => (string) $order->getKey(),
            'order_number' => (string) $order->order_number,
            'outlet_id' => (string) $order->outlet_id,
            'currency' => 'IDR',
            'occurred_at' => ($order->created_at ?? now())->toDateTimeString(),
            'gross_sales' => $gross,
            'discounts' => $discount,
            'tax' => (float) ($order->tax_amount ?? 0),
            'cogs' => $cogs,
            'cash_collected' => $cashCollected,
            'receivable' => (float) max(0, (float) ($order->remaining_amount ?? 0)),
        ], 'pos-retail', 'order:'.$order->getKey());
    }

    public function publishPaymentReceivedAfterCommit(int $paymentId): void
    {
        $this->afterCommit(fn () => $this->emitPaymentReceived($paymentId));
    }

    public function emitPaymentReceived(int $paymentId): ?EventInbox
    {
        $payment = Payment::withoutGlobalScopes()->with('order')->find($paymentId);
        if (! $payment || ! in_array($payment->status, ['success', 'confirmed', 'completed'], true)) {
            return null;
        }

        return $this->emit('payment.received', [
            'payment_id' => (string) $payment->getKey(),
            'order_id' => (string) $payment->order_id,
            'outlet_id' => (string) ($payment->order?->outlet_id ?? ''),
            'currency' => 'IDR',
            'occurred_at' => ($payment->paid_at ?? $payment->created_at ?? now())->toDateTimeString(),
            'amount' => (float) $payment->amount,
        ], 'pos-retail', 'payment:'.$payment->getKey());
    }

    public function publishPaymentRefundedAfterCommit(int $paymentId): void
    {
        $this->afterCommit(fn () => $this->emitPaymentRefunded($paymentId));
    }

    public function emitPaymentRefunded(int $paymentId): ?EventInbox
    {
        $payment = Payment::withoutGlobalScopes()->with('order')->find($paymentId);
        if (! $payment) {
            return null;
        }

        return $this->emit('payment.refunded', [
            'payment_id' => (string) $payment->getKey(),
            'order_id' => (string) $payment->order_id,
            'outlet_id' => (string) ($payment->order?->outlet_id ?? ''),
            'currency' => 'IDR',
            'occurred_at' => now()->toDateTimeString(),
            'amount' => (float) $payment->amount,
        ], 'pos-retail', 'payment:'.$payment->getKey());
    }

    public function publishOrderCancelledAfterCommit(int $orderId, float $saleAmount): void
    {
        $this->afterCommit(fn () => $this->emitOrderCancelled($orderId, $saleAmount));
    }

    public function emitOrderCancelled(int $orderId, float $saleAmount): void
    {
        $order = Order::withoutGlobalScopes()->find($orderId);
        if (! $order || $saleAmount <= 0) {
            return;
        }
        $this->emit('sale.refunded', [
            'order_id' => (string) $order->getKey(),
            'outlet_id' => (string) $order->outlet_id,
            'currency' => 'IDR',
            'occurred_at' => now()->toDateTimeString(),
            'amount' => $saleAmount,
        ], 'pos-retail', 'order_cancel:'.$order->getKey());
    }

    public function publishReturnRefundAfterCommit(int $returnId): void
    {
        $this->afterCommit(fn () => $this->emitReturnRefund($returnId));
    }

    public function emitReturnRefund(int $returnId): ?EventInbox
    {
        $retur = Retur::withoutGlobalScopes()->with('order')->find($returnId);
        if (! $retur) {
            return null;
        }

        return $this->emit('sale.refunded', [
            'return_id' => (string) $retur->getKey(),
            'order_id' => (string) ($retur->order_id ?? ''),
            'outlet_id' => (string) ($retur->outlet_id ?? $retur->order?->outlet_id ?? ''),
            'currency' => 'IDR',
            'occurred_at' => ($retur->completed_at ?? now())->toDateTimeString(),
            'amount' => (float) $retur->total_amount,
        ], 'pos-retail', 'return:'.$retur->getKey());
    }

    public function publishExpenseAfterCommit(int $expenseId): void
    {
        $this->afterCommit(fn () => $this->emitExpense($expenseId));
    }

    public function emitExpense(int $expenseId): ?EventInbox
    {
        $expense = Expense::withoutGlobalScopes()->find($expenseId);
        if (! $expense) {
            return null;
        }

        return $this->emit('expense.recorded', [
            'expense_id' => (string) $expense->getKey(),
            'outlet_id' => (string) $expense->outlet_id,
            'currency' => 'IDR',
            'occurred_at' => ($expense->expense_date ?? now())->toDateString(),
            'amount' => (float) $expense->amount,
            'category' => (string) ($expense->category ?? ''),
        ], 'pos-retail', 'expense:'.$expense->getKey());
    }

    public function publishPurchaseReceivedAfterCommit(int $purchaseOrderId): void
    {
        $this->afterCommit(fn () => $this->emitPurchaseReceived($purchaseOrderId));
    }

    public function emitPurchaseReceived(int $purchaseOrderId): ?EventInbox
    {
        $po = PurchaseOrder::withoutGlobalScopes()->find($purchaseOrderId);
        if (! $po) {
            return null;
        }

        return $this->emit('purchase.received', [
            'purchase_order_id' => (string) $po->getKey(),
            'po_number' => (string) $po->po_number,
            'outlet_id' => (string) ($po->outlet_id ?? ''),
            'currency' => 'IDR',
            'occurred_at' => now()->toDateTimeString(),
            'amount' => (float) $po->total_amount,
        ], 'pos-retail', 'purchase_order:'.$po->getKey());
    }
}
