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

    /**
     * Buat reservasi meja. Bila meja dipilih, cek bentrok jadwal ±2 jam.
     *
     * @return array{reservation_id:int,status:string,reserved_at:string}
     */
    public function createReservation(
        int $outletId,
        ?int $tableId,
        string $customerName,
        ?string $phone,
        int $partySize,
        string $reservedAt,
        ?string $notes = null,
        ?string $email = null
    ): array {
        if (trim($customerName) === '' || $partySize < 1) {
            throw new InvalidArgumentException('Nama pelanggan dan jumlah tamu wajib valid.');
        }
        $ts = strtotime($reservedAt);
        if ($ts === false) {
            throw new InvalidArgumentException('Waktu reservasi tidak valid.');
        }
        $reserved = date('Y-m-d H:i:s', $ts);
        if ($tableId !== null) {
            $stmt = $this->pdo->prepare('SELECT id, capacity FROM resto_tables WHERE id = ? AND outlet_id = ? AND active = 1');
            $stmt->execute([$tableId, $outletId]);
            $table = $stmt->fetch(PDO::FETCH_ASSOC);
            if (! $table) {
                throw new RuntimeException('TABLE_NOT_FOUND');
            }
            if ((int) $table['capacity'] < $partySize) {
                throw new RuntimeException('TABLE_CAPACITY_EXCEEDED');
            }
            $existing = $this->pdo->prepare("SELECT reserved_at FROM reservations WHERE resto_table_id = ? AND status IN ('booked','seated')");
            $existing->execute([$tableId]);
            foreach ($existing->fetchAll(PDO::FETCH_COLUMN) as $at) {
                $other = strtotime((string) $at);
                if ($other !== false && abs($other - $ts) < 2 * 3600) {
                    throw new RuntimeException('TABLE_ALREADY_RESERVED');
                }
            }
        }
        $now = gmdate('Y-m-d H:i:s');
        $cols = 'outlet_id, resto_table_id, customer_name, phone, party_size, reserved_at, status, notes';
        $vals = [$outletId, $tableId, trim($customerName), $phone ? trim($phone) : null, $partySize, $reserved, 'booked', $notes ? trim($notes) : null];
        if ($this->colExists('reservations', 'email')) {
            $cols .= ', email';
            $vals[] = $email !== null && trim($email) !== '' ? trim($email) : null;
        }
        $cols .= ', created_at, updated_at';
        $vals[] = $now;
        $vals[] = $now;
        $placeholders = implode(',', array_fill(0, count($vals), '?'));
        $this->pdo->prepare('INSERT INTO reservations ('.$cols.') VALUES ('.$placeholders.')')->execute($vals);
        $id = (int) $this->pdo->lastInsertId();
        if ($tableId !== null) {
            $this->pdo->prepare("UPDATE resto_tables SET status = 'reserved', updated_at = ? WHERE id = ? AND status = 'available'")->execute([$now, $tableId]);
        }

        return ['reservation_id' => $id, 'status' => 'booked', 'reserved_at' => $reserved];
    }

    public function updateReservationStatus(int $reservationId, string $to): string
    {
        $row = $this->row('SELECT status, resto_table_id FROM reservations WHERE id = ?', [$reservationId]);
        $from = (string) $row['status'];
        $allowed = [
            'booked' => ['seated', 'cancelled', 'no_show'],
            'seated' => ['cancelled', 'no_show'],
            'cancelled' => [],
            'no_show' => [],
        ];
        if (! in_array($to, $allowed[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_RESERVATION_TRANSITION');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->pdo->prepare('UPDATE reservations SET status = ?, updated_at = ? WHERE id = ?')->execute([$to, $now, $reservationId]);
        if (! empty($row['resto_table_id'])) {
            if ($to === 'seated') {
                $this->pdo->prepare("UPDATE resto_tables SET status = 'occupied', updated_at = ? WHERE id = ?")->execute([$now, (int) $row['resto_table_id']]);
            } elseif (in_array($to, ['cancelled', 'no_show'], true)) {
                $this->pdo->prepare("UPDATE resto_tables SET status = 'available', updated_at = ? WHERE id = ? AND status IN ('reserved','occupied')")->execute([$now, (int) $row['resto_table_id']]);
            }
        }

        return $to;
    }

    private function colExists(string $table, string $column): bool
    {
        try {
            $this->pdo->query('SELECT '.$column.' FROM '.$table.' LIMIT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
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
