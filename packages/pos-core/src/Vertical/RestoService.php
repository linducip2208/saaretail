<?php

namespace SaasCore\PosCore\Vertical;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SaasCore\PosCore\Workflows\RestoWorkflow;

/**
 * Layanan domain POS RestO di atas database terisolasi Product Tenant.
 * Operasi order meja, kitchen ticket, dan pembayaran memakai RestoWorkflow.
 */
final class RestoService
{
    private RestoWorkflow $workflow;

    public function __construct(private readonly PDO $pdo, ?RestoWorkflow $workflow = null)
    {
        $this->workflow = $workflow ?? new RestoWorkflow();
    }

    /**
     * @param array<int,array{menu_item_id?:?int,name:string,quantity:float|int,unit_price:int,notes?:?string,station?:?string}> $items
     * @return array{order_id:int,number:string,subtotal:int,service_charge:int,tax:int,total:int,kitchen_ticket_ids:array<int,int>}
     */
    public function openOrder(
        int $outletId,
        ?int $tableId,
        array $items,
        int $guests = 1,
        string $orderType = 'dine_in',
        string $number = ''
    ): array {
        if ($items === []) {
            throw new InvalidArgumentException('Item order restoran wajib ada.');
        }
        if ($guests < 1) {
            throw new InvalidArgumentException('Jumlah tamu minimal 1.');
        }
        if (! in_array($orderType, ['dine_in', 'takeaway', 'delivery'], true)) {
            throw new InvalidArgumentException('Tipe order restoran tidak valid.');
        }
        foreach ($items as $item) {
            if (($item['quantity'] ?? 0) <= 0 || ($item['unit_price'] ?? -1) < 0 || trim((string) ($item['name'] ?? '')) === '') {
                throw new InvalidArgumentException('Item order restoran tidak valid.');
            }
        }
        $billLines = [];
        foreach ($items as $item) {
            $price = (int) $item['unit_price'];
            $qty = (float) $item['quantity'];
            $billLines[] = ['name' => (string) $item['name'], 'price' => $price, 'qty' => $qty];
        }
        $bill = $this->workflow->bill($billLines, 5, 10, $guests);
        $number = $number !== '' ? $number : 'RST-'.gmdate('YmdHis').'-'.random_int(100, 999);

        return $this->atomic(function () use ($outletId, $tableId, $items, $guests, $orderType, $number, $bill) {
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare(
                'INSERT INTO resto_orders (outlet_id, resto_table_id, number, order_type, status, guests, subtotal, service_charge, tax, discount, total, paid_total, opened_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $outletId, $tableId, $number, $orderType, 'open', $guests,
                $bill['subtotal'], $bill['service_charge'], $bill['tax'], 0, $bill['total'], 0, $now, $now, $now,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();
            $ticketIds = [];
            foreach ($items as $item) {
                $amount = (int) round((float) $item['quantity'] * (int) $item['unit_price']);
                $this->pdo->prepare(
                    'INSERT INTO resto_order_items (resto_order_id, menu_item_id, name, quantity, unit_price, amount, notes, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $orderId, $item['menu_item_id'] ?? null, (string) $item['name'], (float) $item['quantity'],
                    (int) $item['unit_price'], $amount, $item['notes'] ?? null, 'pending', $now, $now,
                ]);
                $this->pdo->prepare(
                    'INSERT INTO kitchen_tickets (resto_order_id, station, status, queued_at, created_at, updated_at) VALUES (?,?,?,?,?,?)'
                )->execute([$orderId, $item['station'] ?? null, 'queued', $now, $now, $now]);
                $ticketIds[] = (int) $this->pdo->lastInsertId();
            }
            if ($tableId !== null) {
                $this->pdo->prepare('UPDATE resto_tables SET status = ?, updated_at = ? WHERE id = ?')->execute(['occupied', $now, $tableId]);
            }

            return [
                'order_id' => $orderId, 'number' => $number, 'subtotal' => $bill['subtotal'],
                'service_charge' => $bill['service_charge'], 'tax' => $bill['tax'], 'total' => $bill['total'],
                'kitchen_ticket_ids' => $ticketIds,
            ];
        });
    }

    public function transitionOrder(int $orderId, string $to): string
    {
        return $this->atomic(function () use ($orderId, $to) {
            $row = $this->row('SELECT status, resto_table_id FROM resto_orders WHERE id = ?', [$orderId]);
            $next = $this->workflow->transitionOrder((string) $row['status'], $to);
            $now = gmdate('Y-m-d H:i:s');
            $closedAt = in_array($next, ['paid', 'cancelled'], true) ? $now : null;
            $this->pdo->prepare('UPDATE resto_orders SET status = ?, closed_at = COALESCE(?, closed_at), updated_at = ? WHERE id = ?')
                ->execute([$next, $closedAt, $now, $orderId]);
            if ($closedAt !== null && ! empty($row['resto_table_id'])) {
                $this->pdo->prepare('UPDATE resto_tables SET status = ?, updated_at = ? WHERE id = ?')
                    ->execute(['available', $now, (int) $row['resto_table_id']]);
            }

            return $next;
        });
    }

    public function transitionKitchen(int $ticketId, string $to): string
    {
        return $this->atomic(function () use ($ticketId, $to) {
            $row = $this->row('SELECT status FROM kitchen_tickets WHERE id = ?', [$ticketId]);
            $next = $this->workflow->transitionKitchen((string) $row['status'], $to);
            $now = gmdate('Y-m-d H:i:s');
            $readyAt = $next === 'ready' ? $now : null;
            $this->pdo->prepare('UPDATE kitchen_tickets SET status = ?, ready_at = COALESCE(?, ready_at), updated_at = ? WHERE id = ?')
                ->execute([$next, $readyAt, $now, $ticketId]);

            return $next;
        });
    }

    /** @return array{status:string,paid_total:int,total:int} */
    public function payOrder(int $orderId, int $paidAmount): array
    {
        return $this->atomic(function () use ($orderId, $paidAmount) {
            $row = $this->row('SELECT status, total, resto_table_id FROM resto_orders WHERE id = ?', [$orderId]);
            if ($paidAmount < (int) $row['total']) {
                throw new RuntimeException('PAYMENT_INSUFFICIENT');
            }
            $next = $this->workflow->transitionOrder((string) $row['status'], 'paid');
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare('UPDATE resto_orders SET status = ?, paid_total = ?, closed_at = ?, updated_at = ? WHERE id = ?')
                ->execute([$next, $paidAmount, $now, $now, $orderId]);
            if (! empty($row['resto_table_id'])) {
                $this->pdo->prepare('UPDATE resto_tables SET status = ?, updated_at = ? WHERE id = ?')
                    ->execute(['available', $now, (int) $row['resto_table_id']]);
            }

            return ['status' => $next, 'paid_total' => $paidAmount, 'total' => (int) $row['total']];
        });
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
