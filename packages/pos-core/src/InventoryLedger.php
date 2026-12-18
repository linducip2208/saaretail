<?php

namespace SaasCore\PosCore;

use PDO;
use RuntimeException;

/**
 * Ledger stok POS lintas cabang/gudang/batch (FEFO). Semua mutasi lewat
 * stock_movements + pembaruan stock_balances atomik; stok tidak boleh negatif.
 */
final class InventoryLedger
{
    public function __construct(private readonly PDO $pdo) {}

    public function stockAt(int $branchId, int $warehouseId, int $productId, ?string $batch = null): float
    {
        $sql = 'SELECT COALESCE(SUM(quantity),0) FROM stock_balances WHERE branch_id=? AND warehouse_id=? AND product_id=?';
        $params = [$branchId, $warehouseId, $productId];
        if ($batch !== null) {
            $sql .= ' AND batch_number=?';
            $params[] = $batch;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (float) $stmt->fetchColumn();
    }

    public function stockIn(int $branchId, int $warehouseId, int $productId, float $qty, array $meta = []): void
    {
        $this->assertQty($qty);
        $this->atomic(function () use ($branchId, $warehouseId, $productId, $qty, $meta) {
            $this->addBalance($branchId, $warehouseId, $productId, $meta['batch'] ?? null, $meta['expired_date'] ?? null, $qty);
            $this->movement($branchId, $warehouseId, $productId, $meta['type'] ?? 'in', $qty, $meta);
        });
    }

    private function atomic(callable $fn): void
    {
        $owner = ! $this->pdo->inTransaction();
        if ($owner) {
            $this->pdo->beginTransaction();
        }
        try {
            $fn();
            if ($owner) {
                $this->pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($owner && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function stockOut(int $branchId, int $warehouseId, int $productId, float $qty, array $meta = []): void
    {
        $this->assertQty($qty);
        $this->atomic(function () use ($branchId, $warehouseId, $productId, $qty, $meta) {
            $remaining = $qty;
            $batch = $meta['batch'] ?? null;
            $query = 'SELECT id, quantity FROM stock_balances WHERE branch_id=? AND warehouse_id=? AND product_id=? AND quantity > 0';
            $params = [$branchId, $warehouseId, $productId];
            if ($batch !== null) {
                $query .= ' AND batch_number=?';
                $params[] = $batch;
            }
            $stmt = $this->pdo->prepare($query.' ORDER BY CASE WHEN expired_date IS NULL THEN 1 ELSE 0 END, expired_date ASC, id ASC');
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($remaining, (float) $row['quantity']);
                $this->pdo->prepare('UPDATE stock_balances SET quantity = ROUND(quantity - ?, 3) WHERE id = ?')->execute([$take, $row['id']]);
                $remaining -= $take;
            }
            if ($remaining > 1e-6) {
                throw new RuntimeException('STOCK_INSUFFICIENT');
            }
            $this->movement($branchId, $warehouseId, $productId, $meta['type'] ?? 'out', $qty, $meta);
        });
    }

    private function addBalance(int $branchId, int $warehouseId, int $productId, ?string $batch, ?string $expired, float $qty): void
    {
        $find = $this->pdo->prepare("SELECT id FROM stock_balances WHERE branch_id=? AND warehouse_id=? AND product_id=? AND COALESCE(batch_number,'')=COALESCE(?,'')");
        $find->execute([$branchId, $warehouseId, $productId, $batch]);
        $id = $find->fetchColumn();
        if ($id !== false) {
            $this->pdo->prepare('UPDATE stock_balances SET quantity = ROUND(quantity + ?, 3) WHERE id = ?')->execute([$qty, $id]);

            return;
        }
        $this->pdo->prepare('INSERT INTO stock_balances (branch_id, warehouse_id, product_id, batch_number, expired_date, quantity) VALUES (?,?,?,?,?,?)')
            ->execute([$branchId, $warehouseId, $productId, $batch, $expired, $qty]);
    }

    private function movement(int $branchId, int $warehouseId, int $productId, string $type, float $qty, array $meta): void
    {
        $this->pdo->prepare('INSERT INTO stock_movements (branch_id, warehouse_id, product_id, type, quantity, reference_type, reference_id, created_at) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$branchId, $warehouseId, $productId, $type, $qty, $meta['reference_type'] ?? null, $meta['reference_id'] ?? null, gmdate('Y-m-d H:i:s')]);
    }

    private function assertQty(float $qty): void
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Quantity harus > 0.');
        }
    }
}
