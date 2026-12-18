<?php

namespace Tests\Feature\Saas;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Saas\InventoryService;
use App\Services\Saas\StockTransferService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryArchitectureTest extends SaasTestCase
{
    public function test_ledger_per_branch_warehouse_prevents_negative_and_tracks_stock(): void
    {
        $tenant = $this->makeTenant('toko_inv');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $branchA = Outlet::firstOrFail();
            $branchB = Outlet::create(['name' => 'Cabang B', 'code' => 'INVB', 'active' => true]);
            $warehouseA = Warehouse::create(['outlet_id' => $branchA->getKey(), 'name' => 'Gudang A', 'code' => 'WH-A', 'type' => 'warehouse', 'active' => true]);
            $warehouseB = Warehouse::create(['outlet_id' => $branchB->getKey(), 'name' => 'Gudang B', 'code' => 'WH-B', 'type' => 'warehouse', 'active' => true]);
            $product = Product::create([
                'name' => 'Minyak Goreng 1L', 'selling_price' => 20000, 'cost_price' => 15000,
                'current_stock' => 0, 'active' => true,
            ]);
            $inventory = app(InventoryService::class);

            $inventory->recordIn($product->getKey(), $branchA->getKey(), 100, [
                'warehouse_id' => $warehouseA->getKey(), 'movement_type' => 'opening_balance',
                'reason' => 'Saldo awal', 'unit' => 'pcs',
            ]);
            $inventory->recordIn($product->getKey(), $branchB->getKey(), 50, [
                'warehouse_id' => $warehouseB->getKey(), 'movement_type' => 'opening_balance',
            ]);
            $this->assertSame(100.0, $inventory->balance($product->getKey(), $branchA->getKey(), $warehouseA->getKey()));
            $this->assertSame(50.0, $inventory->balance($product->getKey(), $branchB->getKey(), $warehouseB->getKey()));
            $this->assertSame(150.0, $inventory->companyStock($product->getKey()));
            $this->assertSame(100.0, $inventory->branchStock($product->getKey())[$branchA->getKey()]);
            $this->assertSame(150, (int) $product->fresh()->current_stock);

            $inventory->recordOut($product->getKey(), $branchA->getKey(), 30, [
                'warehouse_id' => $warehouseA->getKey(), 'movement_type' => 'sales_issue',
                'reference_type' => 'order', 'reference_id' => 1,
            ]);
            $this->assertSame(70.0, $inventory->balance($product->getKey(), $branchA->getKey(), $warehouseA->getKey()));

            try {
                $inventory->recordOut($product->getKey(), $branchA->getKey(), 100, [
                    'warehouse_id' => $warehouseA->getKey(), 'movement_type' => 'sales_issue',
                ]);
                $this->fail('Stok negatif seharusnya ditolak.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Stok tidak mencukupi', $e->getMessage());
            }
            $this->assertSame(70.0, $inventory->balance($product->getKey(), $branchA->getKey(), $warehouseA->getKey()));
            $this->assertSame(3, StockMovement::where('product_id', $product->getKey())->count());
            $this->assertTrue(StockMovement::where('movement_type', 'sales_issue')->where('warehouse_id', $warehouseA->getKey())->exists());
            $this->assertSame(2, StockBalance::where('product_id', $product->getKey())->count());
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_central_warehouse_stock_transfer_workflow_and_discrepancy(): void
    {
        $tenant = $this->makeTenant('toko_trf');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $central = Outlet::firstOrFail();
            $branch = Outlet::create(['name' => 'Cabang Tujuan', 'code' => 'TRFB', 'active' => true]);
            $whCentral = Warehouse::create(['outlet_id' => $central->getKey(), 'name' => 'Gudang Pusat', 'code' => 'WHP', 'type' => 'warehouse', 'active' => true]);
            $whBranch = Warehouse::create(['outlet_id' => $branch->getKey(), 'name' => 'Gudang Cabang', 'code' => 'WHC', 'type' => 'warehouse', 'active' => true]);
            $user = User::create(['name' => 'Admin Gudang', 'email' => 'inv@tenant.test', 'password' => bcrypt('password'), 'role' => 'gudang', 'active' => true]);
            $product = Product::create(['name' => 'Beras 5kg', 'selling_price' => 70000, 'cost_price' => 60000, 'current_stock' => 0, 'active' => true]);
            $inventory = app(InventoryService::class);
            $transfers = app(StockTransferService::class);
            $inventory->recordIn($product->getKey(), $central->getKey(), 100, ['warehouse_id' => $whCentral->getKey(), 'movement_type' => 'opening_balance']);

            $trf = $transfers->createDraft($central->getKey(), $branch->getKey(), [
                ['product_id' => $product->getKey(), 'quantity' => 20],
            ], $user->getKey(), ['from_warehouse_id' => $whCentral->getKey(), 'to_warehouse_id' => $whBranch->getKey()]);
            $this->assertSame('draft', $trf->status);
            $this->assertStringStartsWith('TRF-', $trf->transfer_number);

            $trf = $transfers->request($trf, $user->getKey());
            $this->assertSame('requested', $trf->status);
            $trf = $transfers->approve($trf, $user->getKey());
            $this->assertSame('approved', $trf->status);
            $trf = $transfers->ship($trf, $user->getKey());
            $this->assertSame('in_transit', $trf->status);
            $this->assertSame(80.0, $inventory->balance($product->getKey(), $central->getKey(), $whCentral->getKey()));
            $this->assertSame(0.0, $inventory->balance($product->getKey(), $branch->getKey(), $whBranch->getKey()));

            // Setelah dikirim tidak boleh cancel / hapus histori.
            try {
                $transfers->cancel($trf, $user->getKey());
                $this->fail('Cancel setelah in_transit seharusnya ditolak.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('tidak mengizinkan', $e->getMessage());
            }

            // Terima dengan selisih 18 dari 20.
            $trf = $transfers->receive($trf, $user->getKey(), [['product_id' => $product->getKey(), 'received_quantity' => 18]]);
            $this->assertSame('received', $trf->status);
            $this->assertSame(18.0, $inventory->balance($product->getKey(), $branch->getKey(), $whBranch->getKey()));
            $this->assertStringContainsString('kirim 20 diterima 18', (string) $trf->discrepancy_notes);
            $this->assertSame(80.0, $inventory->balance($product->getKey(), $central->getKey(), $whCentral->getKey()));

            $trf = $transfers->complete($trf, $user->getKey());
            $this->assertSame('completed', $trf->status);
            $this->assertSame(1, StockMovement::where('movement_type', 'transfer_out')->count());
            $this->assertSame(1, StockMovement::where('movement_type', 'transfer_in')->count());

            // Transfer draft bisa dibatalkan.
            $draft = $transfers->createDraft($central->getKey(), $branch->getKey(), [['product_id' => $product->getKey(), 'quantity' => 5]], $user->getKey());
            $draft = $transfers->cancel($draft, $user->getKey());
            $this->assertSame('cancelled', $draft->status);
        } finally {
            $db->restoreCentral();
        }
    }
}
