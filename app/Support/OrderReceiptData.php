<?php

namespace App\Support;

use App\Models\Order;

/**
 * Bentuk data struk yang dipakai ulang cetak thermal (`prints.receipt`),
 * PDF email, dan API. Satu sumber agar tampilan struk konsisten.
 */
final class OrderReceiptData
{
    public static function for(Order $order): array
    {
        $order->loadMissing([
            'orderItems.product', 'orderItems.productVariant',
            'payments.paymentMethod', 'customer', 'outlet', 'user',
        ]);

        preg_match('/\[promo:(.*?)\]/', (string) $order->notes, $m);

        return [
            'order_number' => $order->order_number,
            'queue_number' => $order->queue_number,
            'created_at' => $order->created_at,
            'subtotal' => $order->subtotal,
            'discount_amount' => $order->discount_amount,
            'promo_name' => $m[1] ?? null,
            'tax_amount' => $order->tax_amount,
            'total_amount' => $order->total_amount,
            'currency' => $order->currency ?: 'IDR',
            'exchange_rate' => (float) ($order->exchange_rate ?? 1),
            'remaining_amount' => $order->remaining_amount,
            'customer' => $order->customer ? ['name' => $order->customer->name] : null,
            'items' => $order->orderItems->map(fn ($i) => [
                'product' => ['name' => $i->product?->name],
                'variant' => $i->productVariant?->name,
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'subtotal' => $i->subtotal,
                'notes' => $i->notes,
            ])->toArray(),
            'payments' => $order->payments->map(fn ($p) => [
                'amount' => $p->amount,
                'method' => $p->paymentMethod?->name ?? 'Bayar',
            ])->toArray(),
        ];
    }
}
