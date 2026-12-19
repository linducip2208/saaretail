<?php

namespace SaasCore\PosCore\Vertical;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use SaasCore\PosCore\Workflows\BengkelWorkflow;

/**
 * Layanan domain POS Bengkel: pelanggan, kendaraan, work order, estimasi, dan histori status.
 */
final class BengkelService
{
    private BengkelWorkflow $workflow;

    public function __construct(private readonly PDO $pdo, ?BengkelWorkflow $workflow = null)
    {
        $this->workflow = $workflow ?? new BengkelWorkflow();
    }

    /**
     * @param array<int,array{type?:string,name:string,price:int,qty:int,spare_part_id?:?int}> $items
     * @return array{work_order_id:int,customer_id:int,vehicle_id:int,number:string,status:string,labor:int,parts:int,discount:int,tax:int,total:int}
     */
    public function openWorkOrder(
        int $branchId,
        string $customerName,
        string $phone,
        string $plateNumber,
        string $brand,
        array $items,
        int $discount = 0,
        int $taxPercent = 11,
        string $number = ''
    ): array {
        if ($items === []) {
            throw new InvalidArgumentException('Item work order wajib ada.');
        }
        $labor = [];
        $parts = [];
        foreach ($items as $item) {
            $type = $item['type'] ?? 'labor';
            if (! in_array($type, ['labor', 'part'], true) || ($item['price'] ?? -1) < 0 || ($item['qty'] ?? 0) < 1) {
                throw new InvalidArgumentException('Item work order tidak valid.');
            }
            $row = ['name' => (string) $item['name'], 'price' => (int) $item['price'], 'qty' => (int) $item['qty']];
            if ($type === 'part') {
                $parts[] = $row;
            } else {
                $labor[] = $row;
            }
        }
        $estimate = $this->workflow->estimate($labor, $parts, $discount, $taxPercent);
        $number = $number !== '' ? $number : 'WO-'.gmdate('YmdHis').'-'.random_int(100, 999);

        return $this->atomic(function () use ($branchId, $customerName, $phone, $plateNumber, $brand, $items, $number, $estimate) {
            $now = gmdate('Y-m-d H:i:s');
            $customer = $this->find('SELECT id FROM customers WHERE branch_id = ? AND phone = ? LIMIT 1', [$branchId, $phone]);
            if ($customer) {
                $customerId = (int) $customer['id'];
            } else {
                $this->pdo->prepare('INSERT INTO customers (branch_id, name, phone, created_at, updated_at) VALUES (?,?,?,?,?)')
                    ->execute([$branchId, $customerName, $phone, $now, $now]);
                $customerId = (int) $this->pdo->lastInsertId();
            }

            $vehicle = $this->find('SELECT id, customer_id FROM vehicles WHERE plate_number = ?', [$plateNumber]);
            if ($vehicle) {
                $vehicleId = (int) $vehicle['id'];
            } else {
                $this->pdo->prepare('INSERT INTO vehicles (customer_id, plate_number, brand, created_at, updated_at) VALUES (?,?,?,?,?)')
                    ->execute([$customerId, $plateNumber, $brand, $now, $now]);
                $vehicleId = (int) $this->pdo->lastInsertId();
            }

            $this->pdo->prepare(
                'INSERT INTO work_orders (branch_id, customer_id, vehicle_id, number, status, estimated_total, approved_total, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([$branchId, $customerId, $vehicleId, $number, 'draft', $estimate['total'], 0, $now, $now]);
            $workOrderId = (int) $this->pdo->lastInsertId();

            foreach ($items as $item) {
                $type = $item['type'] ?? 'labor';
                $qty = (int) $item['qty'];
                $price = (int) $item['price'];
                $this->pdo->prepare(
                    'INSERT INTO work_order_items (work_order_id, item_type, spare_part_id, name, quantity, unit_price, amount, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $workOrderId, $type, $item['spare_part_id'] ?? null, (string) $item['name'],
                    $qty, $price, $qty * $price, $now, $now,
                ]);
            }
            $this->pdo->prepare('INSERT INTO work_order_status_histories (work_order_id, from_status, to_status, notes, created_at) VALUES (?,?,?,?,?)')
                ->execute([$workOrderId, null, 'draft', 'Work order dibuat', $now]);

            return [
                'work_order_id' => $workOrderId, 'customer_id' => $customerId, 'vehicle_id' => $vehicleId,
                'number' => $number, 'status' => 'draft', 'labor' => $estimate['labor'], 'parts' => $estimate['parts'],
                'discount' => $estimate['discount'], 'tax' => $estimate['tax'], 'total' => $estimate['total'],
            ];
        });
    }

    public function transition(int $workOrderId, string $to, ?string $actorName = null): string
    {
        return $this->atomic(function () use ($workOrderId, $to, $actorName) {
            $row = $this->row('SELECT status, estimated_total FROM work_orders WHERE id = ?', [$workOrderId]);
            $next = $this->workflow->transition((string) $row['status'], $to);
            $now = gmdate('Y-m-d H:i:s');
            $completedAt = $next === 'completed' ? $now : null;
            $this->pdo->prepare('UPDATE work_orders SET status = ?, completed_at = COALESCE(?, completed_at), updated_at = ? WHERE id = ?')
                ->execute([$next, $completedAt, $now, $workOrderId]);
            if ($next === 'approved') {
                $this->pdo->prepare('UPDATE work_orders SET approved_total = estimated_total WHERE id = ?')->execute([$workOrderId]);
            }
            $this->pdo->prepare('INSERT INTO work_order_status_histories (work_order_id, from_status, to_status, actor_name, created_at) VALUES (?,?,?,?,?)')
                ->execute([$workOrderId, (string) $row['status'], $next, $actorName, $now]);

            return $next;
        });
    }

    /** @return array{work_order_id:int,estimated_total:int,status:string} */
    public function addItem(int $workOrderId, string $type, string $name, int $qty, int $unitPrice, ?int $sparePartId = null): array
    {
        if (! in_array($type, ['labor', 'part'], true) || $qty < 1 || $unitPrice < 0 || trim($name) === '') {
            throw new InvalidArgumentException('Item work order tidak valid.');
        }

        return $this->atomic(function () use ($workOrderId, $type, $name, $qty, $unitPrice, $sparePartId) {
            $order = $this->row('SELECT status FROM work_orders WHERE id = ?', [$workOrderId]);
            if (! in_array((string) $order['status'], ['draft', 'estimated'], true)) {
                throw new RuntimeException('WORK_ORDER_LOCKED');
            }
            $stmt = $this->pdo->prepare('SELECT item_type, name, quantity, unit_price FROM work_order_items WHERE work_order_id = ?');
            $stmt->execute([$workOrderId]);
            $labor = [];
            $parts = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $existing) {
                $line = ['name' => (string) $existing['name'], 'price' => (int) $existing['unit_price'], 'qty' => (int) $existing['quantity']];
                if ($existing['item_type'] === 'part') {
                    $parts[] = $line;
                } else {
                    $labor[] = $line;
                }
            }
            $new = ['name' => $name, 'price' => $unitPrice, 'qty' => $qty];
            if ($type === 'part') {
                $parts[] = $new;
            } else {
                $labor[] = $new;
            }
            $estimate = $this->workflow->estimate($labor, $parts, 0, 11);
            $now = gmdate('Y-m-d H:i:s');
            $this->pdo->prepare(
                'INSERT INTO work_order_items (work_order_id, item_type, spare_part_id, name, quantity, unit_price, amount, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([$workOrderId, $type, $sparePartId, $name, $qty, $unitPrice, $qty * $unitPrice, $now, $now]);
            $this->pdo->prepare('UPDATE work_orders SET estimated_total = ?, updated_at = ? WHERE id = ?')
                ->execute([$estimate['total'], $now, $workOrderId]);

            return ['work_order_id' => $workOrderId, 'estimated_total' => $estimate['total'], 'status' => 'estimated'];
        });
    }

    /** @param array<int,mixed> $params */
    private function find(string $sql, array $params): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @param array<int,mixed> $params */
    private function row(string $sql, array $params): array
    {
        $row = $this->find($sql, $params);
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
