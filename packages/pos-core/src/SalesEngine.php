<?php

namespace SaasCore\PosCore;

use PDO;
use RuntimeException;

/**
 * Transaksi penjualan POS: hitung total (discount/tax), validasi pembayaran,
 * kurangi stok via InventoryLedger dalam satu transaksi DB.
 */
final class SalesEngine
{
    public function __construct(private readonly PDO $pdo, private readonly InventoryLedger $inventory) {}

    /**
     * @param array<int,array{product_id:int, quantity:float, unit_price:int, warehouse_id:int, batch?:?string}> $items
     * @param array<int,array{method:string, amount:int}> $payments
     * @return array{order_id:int, number:string, total:int, payment_total:int, change:int}
     */
    public function createSale(int $branchId, string $number, array $items, array $payments, int $discount = 0, int $taxPercent = 0, ?int $userId = null): array
    {
        if ($items === []) {
            throw new \InvalidArgumentException('Item penjualan wajib ada.');
        }
        $subtotal = 0;
        foreach ($items as $item) {
            if (($item['quantity'] ?? 0) <= 0 || ($item['unit_price'] ?? -1) < 0) {
                throw new \InvalidArgumentException('Item tidak valid.');
            }
            $subtotal += (int) round($item['quantity'] * $item['unit_price']);
        }
        $discount = max(0, min($discount, $subtotal));
        $taxable = $subtotal - $discount;
        $tax = (int) floor($taxable * max(0, min(100, $taxPercent)) / 100);
        $total = $taxable + $tax;
        $paymentTotal = array_sum(array_map(fn ($p) => (int) $p['amount'], $payments));
        if ($paymentTotal < $total) {
            throw new RuntimeException('PAYMENT_INSUFFICIENT');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO orders (branch_id, number, subtotal, discount_amount, tax_amount, total, status, user_id, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$branchId, $number, $subtotal, $discount, $tax, $total, 'paid', $userId, gmdate('Y-m-d H:i:s')]);
            $orderId = (int) $this->pdo->lastInsertId();
            foreach ($items as $item) {
                $amount = (int) round($item['quantity'] * $item['unit_price']);
                $this->pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price, amount) VALUES (?,?,?,?,?)')
                    ->execute([$orderId, $item['product_id'], $item['quantity'], $item['unit_price'], $amount]);
                $this->inventory->stockOut($branchId, $item['warehouse_id'], $item['product_id'], (float) $item['quantity'], [
                    'batch' => $item['batch'] ?? null, 'type' => 'sale', 'reference_type' => 'order', 'reference_id' => $orderId,
                ]);
            }
            foreach ($payments as $p) {
                $this->pdo->prepare('INSERT INTO payments (order_id, method, amount, created_at) VALUES (?,?,?,?)')
                    ->execute([$orderId, $p['method'], (int) $p['amount'], gmdate('Y-m-d H:i:s')]);
            }
            $this->pdo->commit();

            return ['order_id' => $orderId, 'number' => $number, 'total' => $total, 'payment_total' => $paymentTotal, 'change' => $paymentTotal - $total];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
