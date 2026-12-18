<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SaasCore\PosCore\InventoryLedger;
use SaasCore\PosCore\SalesEngine;

class PosCoreFoundationTest extends TestCase
{
    private \PDO $pdo;
    private InventoryLedger $inventory;
    private SalesEngine $sales;

    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2).'/packages/pos-core/src/InventoryLedger.php';
        require_once dirname(__DIR__, 2).'/packages/pos-core/src/SalesEngine.php';
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        foreach ([
            'CREATE TABLE stock_balances (id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER, warehouse_id INTEGER, product_id INTEGER, batch_number TEXT NULL, expired_date TEXT NULL, quantity REAL DEFAULT 0)',
            'CREATE TABLE stock_movements (id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER, warehouse_id INTEGER, product_id INTEGER, type TEXT, quantity REAL, reference_type TEXT NULL, reference_id INTEGER NULL, created_at TEXT)',
            'CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER, number TEXT UNIQUE, subtotal INTEGER, discount_amount INTEGER, tax_amount INTEGER, total INTEGER, status TEXT, user_id INTEGER NULL, created_at TEXT)',
            'CREATE TABLE order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, quantity REAL, unit_price INTEGER, amount INTEGER)',
            'CREATE TABLE payments (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, method TEXT, amount INTEGER, created_at TEXT)',
        ] as $sql) {
            $this->pdo->exec($sql);
        }
        $this->inventory = new InventoryLedger($this->pdo);
        $this->sales = new SalesEngine($this->pdo, $this->inventory);
    }

    public function test_stock_in_out_fefo_and_branch_warehouse_isolation(): void
    {
        $this->inventory->stockIn(1, 1, 10, 5, ['batch' => 'B-LATE', 'expired_date' => '2027-12-31']);
        $this->inventory->stockIn(1, 1, 10, 3, ['batch' => 'B-EARLY', 'expired_date' => '2027-01-01']);
        $this->inventory->stockIn(2, 2, 10, 7, ['batch' => 'B-OTHER', 'expired_date' => '2027-01-01']);
        $this->assertSame(8.0, $this->inventory->stockAt(1, 1, 10));
        $this->assertSame(7.0, $this->inventory->stockAt(2, 2, 10));

        // FEFO: batch kadaluarsa lebih awal dipakai dulu; sisa 1 di batch awal, 5 batch akhir.
        $this->inventory->stockOut(1, 1, 10, 7, ['type' => 'sale']);
        $this->assertSame(0.0, $this->inventory->stockAt(1, 1, 10, 'B-EARLY'));
        $this->assertSame(1.0, $this->inventory->stockAt(1, 1, 10, 'B-LATE'));
        $this->assertSame(7.0, $this->inventory->stockAt(2, 2, 10));
    }

    public function test_sale_totals_discount_tax_stock_and_rollback_on_insufficient_stock(): void
    {
        $this->inventory->stockIn(1, 1, 10, 5);
        $this->inventory->stockIn(1, 1, 20, 2);
        $sale = $this->sales->createSale(1, 'POS-001', [
            ['product_id' => 10, 'quantity' => 2, 'unit_price' => 10000, 'warehouse_id' => 1],
            ['product_id' => 20, 'quantity' => 1, 'unit_price' => 15000, 'warehouse_id' => 1],
        ], [
            ['method' => 'cash', 'amount' => 30000],
            ['method' => 'qris', 'amount' => 5000],
        ], 5000, 10);
        // subtotal 35000 - diskon 5000 = 30000; pajak 10% = 3000; total 33000; bayar 35000 kembalian 2000.
        $this->assertSame(33000, $sale['total']);
        $this->assertSame(2000, $sale['change']);
        $this->assertSame(3.0, $this->inventory->stockAt(1, 1, 10));
        $this->assertSame(1.0, $this->inventory->stockAt(1, 1, 20));

        // Stok kurang: transaksi rollback; tidak ada order/payment/movement tambahan.
        $beforeOrders = (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $beforeMoves = (int) $this->pdo->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn();
        try {
            $this->sales->createSale(1, 'POS-002', [
                ['product_id' => 10, 'quantity' => 99, 'unit_price' => 10000, 'warehouse_id' => 1],
            ], [['method' => 'cash', 'amount' => 999999]]);
            $this->fail('Stok kurang harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('STOCK_INSUFFICIENT', $e->getMessage());
        }
        $this->assertSame($beforeOrders, (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn());
        $this->assertSame($beforeMoves, (int) $this->pdo->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn());
        $this->assertSame(3.0, $this->inventory->stockAt(1, 1, 10));
    }

    public function test_payment_insufficient_rejected_before_any_stock_or_order_write(): void
    {
        $this->inventory->stockIn(1, 1, 10, 5);
        try {
            $this->sales->createSale(1, 'POS-003', [['product_id' => 10, 'quantity' => 1, 'unit_price' => 10000, 'warehouse_id' => 1]], [['method' => 'cash', 'amount' => 5000]]);
            $this->fail('Pembayaran kurang harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('PAYMENT_INSUFFICIENT', $e->getMessage());
        }
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn());
        $this->assertSame(5.0, $this->inventory->stockAt(1, 1, 10));
    }
}
