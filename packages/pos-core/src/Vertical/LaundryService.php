<?php

namespace SaasCore\PosCore\Vertical;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SaasCore\PosCore\Workflows\LaundryWorkflow;

/**
 * Layanan domain POS Laundry: order kiloan/satuan/paket, express, deposit, tahap proses, pickup/delivery.
 */
final class LaundryService
{
    private LaundryWorkflow $workflow;

    public function __construct(private readonly PDO $pdo, ?LaundryWorkflow $workflow = null)
    {
        $this->workflow = $workflow ?? new LaundryWorkflow();
    }

    /**
     * @param array<int,array{laundry_service_id?:?int,name:string,type?:string,price:int,qty:float|int,notes?:?string}> $items
     * @return array{order_id:int,number:string,subtotal:int,express_fee:int,total:int,deposit:int,remaining:int}
     */
    public function createOrder(
        int $outletId,
        ?int $customerId,
        array $items,
        bool $express = false,
        int $deposit = 0,
        bool $pickupDelivery = false,
        ?string $address = null,
        string $number = ''
    ): array {
        if ($items === []) {
            throw new InvalidArgumentException('Item laundry wajib ada.');
        }
        foreach ($items as $item) {
            if (! in_array($item['type'] ?? 'weight', ['weight', 'unit', 'package'], true)) {
                throw new InvalidArgumentException('Tipe layanan laundry tidak valid.');
            }
            if (($item['price'] ?? -1) < 0 || ($item['qty'] ?? 0) <= 0) {
                throw new InvalidArgumentException('Item laundry tidak valid.');
            }
        }
        $price = $this->workflow->price($items, $express, $deposit, 50);
        $number = $number !== '' ? $number : 'LDY-'.gmdate('YmdHis').'-'.random_int(100, 999);

        return $this->atomic(function () use ($outletId, $customerId, $items, $express, $pickupDelivery, $address, $number, $price) {
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare(
                'INSERT INTO laundry_orders (outlet_id, customer_id, number, status, is_express, subtotal, express_fee, total, deposit, remaining, pickup_delivery, pickup_address, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $outletId, $customerId, $number, 'received', $express ? 1 : 0,
                $price['subtotal'], $price['express'], $price['total'], $price['deposit'], $price['remaining'],
                $pickupDelivery ? 1 : 0, $address, $now, $now,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();
            foreach ($items as $item) {
                $qty = (float) $item['qty'];
                $unit = (int) $item['price'];
                $this->pdo->prepare(
                    'INSERT INTO laundry_order_items (laundry_order_id, laundry_service_id, name, type, quantity, unit_price, amount, notes, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $orderId, $item['laundry_service_id'] ?? null, (string) $item['name'], $item['type'] ?? 'weight',
                    $qty, $unit, (int) round($qty * $unit), $item['notes'] ?? null, $now, $now,
                ]);
            }
            $this->pdo->prepare('INSERT INTO laundry_status_histories (laundry_order_id, from_status, to_status, notes, created_at) VALUES (?,?,?,?,?)')
                ->execute([$orderId, null, 'received', 'Order laundry dibuat', $now]);

            return [
                'order_id' => $orderId, 'number' => $number, 'subtotal' => $price['subtotal'],
                'express_fee' => $price['express'], 'total' => $price['total'],
                'deposit' => $price['deposit'], 'remaining' => $price['remaining'],
            ];
        });
    }

    public function transition(int $orderId, string $to, ?string $actorName = null): string
    {
        return $this->atomic(function () use ($orderId, $to, $actorName) {
            $row = $this->row('SELECT status FROM laundry_orders WHERE id = ?', [$orderId]);
            $next = $this->workflow->transition((string) $row['status'], $to);
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare('UPDATE laundry_orders SET status = ?, remaining = CASE WHEN ? = ? THEN 0 ELSE remaining END, updated_at = ? WHERE id = ?')
                ->execute([$next, $next, 'paid', $now, $orderId]);
            $this->pdo->prepare('INSERT INTO laundry_status_histories (laundry_order_id, from_status, to_status, actor_name, created_at) VALUES (?,?,?,?,?)')
                ->execute([$orderId, (string) $row['status'], $next, $actorName, $now]);

            return $next;
        });
    }

    public function schedulePickup(int $orderId, string $type, ?string $courierName, ?string $scheduledAt, ?string $address = null): int
    {
        if (! in_array($type, ['pickup', 'delivery'], true)) {
            throw new InvalidArgumentException('Tipe pickup/delivery tidak valid.');
        }
        $this->row('SELECT id FROM laundry_orders WHERE id = ?', [$orderId]);
        $this->pdo->prepare(
            'INSERT INTO laundry_pickups (laundry_order_id, type, courier_name, scheduled_at, status, address, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?)'
        )->execute([$orderId, $type, $courierName, $scheduledAt, 'scheduled', $address, gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s')]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<int,mixed> $params */
    private function row(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (! $row) {
            throw new RuntimeException('NOT_FOUND');
        }

        return $row;
    }

    private function atomic(callable $fn): mixed
    {
        $owner = ! $this->pdo->inTransaction();
        if ($owner) {
            $this->pdo->beginTransaction();
        }
        try {
            $result = $fn();
            if ($owner) {
                $this->pdo->commit();
            }

            return $result;
        } catch (\Throwable $e) {
            if ($owner && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
