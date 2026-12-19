<?php

namespace Tests\Feature\Saas;

use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\ProductTenantProvisioner;
use Illuminate\Support\Facades\DB;
use SaasCore\PosCore\Vertical\ApotekService;
use SaasCore\PosCore\Vertical\BengkelService;
use SaasCore\PosCore\Vertical\LaundryService;
use SaasCore\PosCore\Vertical\RestoService;

/**
 * Layanan domain vertikal dijalankan di atas skema Product Tenant hasil migrasi nyata.
 */
class VerticalDomainRuntimeTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $base = dirname(__DIR__, 3).'/packages/pos-core/src';
        foreach ([
            'Vertical/RestoService.php', 'Vertical/BengkelService.php',
            'Vertical/LaundryService.php', 'Vertical/ApotekService.php',
            'Workflows/RestoWorkflow.php', 'Workflows/BengkelWorkflow.php',
            'Workflows/LaundryWorkflow.php', 'Workflows/ApotekWorkflow.php',
        ] as $file) {
            require_once $base.'/'.$file;
        }
    }

    public function test_resto_service_on_provisioned_tenant_database(): void
    {
        [$tenant, $provisioner, $manager] = $this->context();
        $pt = $provisioner->create($tenant->fresh(), 'pos-resto');
        $pt->refresh();
        $this->assertSame('active', $pt->status);
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $outletId = (int) DB::connection('product_tenant')->table('outlets')->value('id');
            $tableId = (int) DB::connection('product_tenant')->table('resto_tables')->insertGetId([
                'outlet_id' => $outletId, 'code' => 'M01', 'name' => 'Meja 01', 'capacity' => 4,
                'status' => 'available', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $svc = new RestoService($pdo);
            $order = $svc->openOrder($outletId, $tableId, [
                ['name' => 'Nasi Goreng', 'quantity' => 2, 'unit_price' => 25000, 'station' => 'grill'],
                ['name' => 'Es Teh', 'quantity' => 2, 'unit_price' => 8000, 'station' => 'bar'],
            ], 2);
            $this->assertSame(66000, $order['subtotal']);
            $this->assertSame(3300, $order['service_charge']);
            $this->assertSame(6930, $order['tax']);
            $this->assertSame(76230, $order['total']);
            $this->assertCount(2, $order['kitchen_ticket_ids']);
            $this->assertSame('occupied', DB::connection('product_tenant')->table('resto_tables')->where('id', $tableId)->value('status'));
            $this->assertSame(2, DB::connection('product_tenant')->table('kitchen_tickets')->where('status', 'queued')->count());

            $ticketId = $order['kitchen_ticket_ids'][0];
            $this->assertSame('firing', $svc->transitionKitchen($ticketId, 'firing'));
            $this->assertSame('preparing', $svc->transitionKitchen($ticketId, 'preparing'));
            $this->assertSame('ready', $svc->transitionKitchen($ticketId, 'ready'));

            $this->assertSame('confirmed', $svc->transitionOrder($order['order_id'], 'confirmed'));
            $this->assertSame('preparing', $svc->transitionOrder($order['order_id'], 'preparing'));
            $this->assertSame('ready', $svc->transitionOrder($order['order_id'], 'ready'));
            $this->assertSame('served', $svc->transitionOrder($order['order_id'], 'served'));
            try {
                $svc->payOrder($order['order_id'], 70000);
                $this->fail('Pembayaran kurang harus ditolak.');
            } catch (\RuntimeException $e) {
                $this->assertSame('PAYMENT_INSUFFICIENT', $e->getMessage());
            }
            $paid = $svc->payOrder($order['order_id'], 80000);
            $this->assertSame('paid', $paid['status']);
            $this->assertSame(80000, $paid['paid_total']);
            $this->assertSame('available', DB::connection('product_tenant')->table('resto_tables')->where('id', $tableId)->value('status'));
            $this->assertNotNull(DB::connection('product_tenant')->table('resto_orders')->where('id', $order['order_id'])->value('closed_at'));

            try {
                $svc->transitionOrder($order['order_id'], 'preparing');
                $this->fail('Transisi tidak valid harus ditolak.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('INVALID_ORDER_TRANSITION', $e->getMessage());
            }
        } finally {
            $manager->restore();
        }
    }

    public function test_bengkel_service_on_provisioned_tenant_database(): void
    {
        [$tenant, $provisioner, $manager] = $this->context();
        $pt = $provisioner->create($tenant->fresh(), 'pos-bengkel');
        $pt->refresh();
        $this->assertSame('active', $pt->status);
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $branchId = (int) DB::connection('product_tenant')->table('branches')->value('id');
            $svc = new BengkelService($pdo);
            $wo = $svc->openWorkOrder($branchId, 'Budi', '08123456789', 'B 1234 XYZ', 'Toyota', [
                ['type' => 'labor', 'name' => 'Jasa servis', 'price' => 150000, 'qty' => 1],
                ['type' => 'part', 'name' => 'Oli', 'price' => 75000, 'qty' => 2],
            ], 20000, 11);
            $this->assertSame(300000, $wo['labor'] + $wo['parts']);
            $this->assertSame(20000, $wo['discount']);
            $this->assertSame(30800, $wo['tax']);
            $this->assertSame(310800, $wo['total']);
            $this->assertSame('draft', $wo['status']);

            // Pelanggan & kendaraan yang sama dipakai ulang pada work order kedua.
            $wo2 = $svc->openWorkOrder($branchId, 'Budi', '08123456789', 'B 1234 XYZ', 'Toyota', [
                ['type' => 'labor', 'name' => 'Cek rem', 'price' => 50000, 'qty' => 1],
            ]);
            $this->assertSame($wo['customer_id'], $wo2['customer_id']);
            $this->assertSame($wo['vehicle_id'], $wo2['vehicle_id']);
            $this->assertSame(2, DB::connection('product_tenant')->table('work_orders')->count());

            $this->assertSame('estimated', $svc->transition($wo['work_order_id'], 'estimated'));
            $added = $svc->addItem($wo['work_order_id'], 'labor', 'Servis AC', 1, 50000);
            $this->assertSame(388500, $added['estimated_total']); // 300000+50000 + 11% tax
            $this->assertSame('approved', $svc->transition($wo['work_order_id'], 'approved'));
            $this->assertSame(388500, (int) DB::connection('product_tenant')->table('work_orders')->where('id', $wo['work_order_id'])->value('approved_total'));
            $this->assertSame('in_progress', $svc->transition($wo['work_order_id'], 'in_progress', 'Mekanik A'));
            $this->assertSame('qc', $svc->transition($wo['work_order_id'], 'qc'));
            $this->assertSame('rework', $svc->transition($wo['work_order_id'], 'rework'));
            $this->assertSame('in_progress', $svc->transition($wo['work_order_id'], 'in_progress'));
            $this->assertSame('qc', $svc->transition($wo['work_order_id'], 'qc'));
            $this->assertSame('completed', $svc->transition($wo['work_order_id'], 'completed'));
            $this->assertSame('invoiced', $svc->transition($wo['work_order_id'], 'invoiced'));
            $this->assertSame('paid', $svc->transition($wo['work_order_id'], 'paid'));
            $this->assertGreaterThanOrEqual(9, DB::connection('product_tenant')->table('work_order_status_histories')->where('work_order_id', $wo['work_order_id'])->count());
            $this->assertNotNull(DB::connection('product_tenant')->table('work_orders')->where('id', $wo['work_order_id'])->value('completed_at'));
        } finally {
            $manager->restore();
        }
    }

    public function test_laundry_service_on_provisioned_tenant_database(): void
    {
        [$tenant, $provisioner, $manager] = $this->context();
        $pt = $provisioner->create($tenant->fresh(), 'pos-laundry');
        $pt->refresh();
        $this->assertSame('active', $pt->status);
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $outletId = (int) DB::connection('product_tenant')->table('outlets')->value('id');
            $svc = new LaundryService($pdo);
            $order = $svc->createOrder($outletId, null, [
                ['name' => 'Cuci kering', 'type' => 'weight', 'price' => 7000, 'qty' => 3.5],
                ['name' => 'Paket bedcover', 'type' => 'package', 'price' => 25000, 'qty' => 1],
            ], true, 20000, true, 'Jl. Merdeka 1');
            $this->assertSame(49500, $order['subtotal']);
            $this->assertSame(24750, $order['express_fee']);
            $this->assertSame(74250, $order['total']);
            $this->assertSame(20000, $order['deposit']);
            $this->assertSame(54250, $order['remaining']);
            $this->assertSame(2, DB::connection('product_tenant')->table('laundry_order_items')->where('laundry_order_id', $order['order_id'])->count());

            $pickupId = $svc->schedulePickup($order['order_id'], 'delivery', 'Kurir Andi', '2026-12-20 10:00:00', 'Jl. Merdeka 1');
            $this->assertSame('scheduled', DB::connection('product_tenant')->table('laundry_pickups')->where('id', $pickupId)->value('status'));

            foreach (['washing', 'drying', 'ironing', 'packing', 'qc', 'ready', 'delivered', 'paid'] as $next) {
                $this->assertSame($next, $svc->transition($order['order_id'], $next, 'Staf Laundry'));
            }
            $row = DB::connection('product_tenant')->table('laundry_orders')->where('id', $order['order_id'])->first();
            $this->assertSame('paid', $row->status);
            $this->assertSame(0, (int) $row->remaining);
            $this->assertSame(9, DB::connection('product_tenant')->table('laundry_status_histories')->where('laundry_order_id', $order['order_id'])->count());
            try {
                $svc->transition($order['order_id'], 'washing');
                $this->fail('Transisi laundry tidak valid harus ditolak.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('INVALID_LAUNDRY_TRANSITION', $e->getMessage());
            }
        } finally {
            $manager->restore();
        }
    }

    public function test_apotek_service_fefo_dispensing_role_guard_and_expiry(): void
    {
        [$tenant, $provisioner, $manager] = $this->context();
        $pt = $provisioner->create($tenant->fresh(), 'pos-apotek');
        $pt->refresh();
        $this->assertSame('active', $pt->status);
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $outletId = (int) DB::connection('product_tenant')->table('outlets')->value('id');
            $medicineId = (int) DB::connection('product_tenant')->table('medicines')->insertGetId([
                'outlet_id' => $outletId, 'sku' => 'PARA-500', 'name' => 'Paracetamol 500mg',
                'unit' => 'tablet', 'price' => 1500, 'is_controlled' => false, 'active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $svc = new ApotekService($pdo);
            $svc->addBatch($medicineId, 'B-LATE', '2027-12-31', 5, 600);
            $svc->addBatch($medicineId, 'B-EARLY', '2027-01-01', 3, 600);
            $svc->addBatch($medicineId, 'B-EXP', '2020-01-01', 10, 500);
            // Batch sama menambah quantity (bukan baris baru).
            $svc->addBatch($medicineId, 'B-LATE', '2027-12-31', 2, 600);
            $this->assertSame(3, DB::connection('product_tenant')->table('medicine_batches')->count());
            $this->assertSame(7.0, (float) DB::connection('product_tenant')->table('medicine_batches')->where('batch_number', 'B-LATE')->value('quantity'));

            $rx = $svc->createPrescription($outletId, 'Siti', 'dr. Ahmad', [
                ['medicine_id' => $medicineId, 'medicine_name' => 'Paracetamol 500mg', 'dosage' => '3x1', 'quantity' => 8, 'unit_price' => 1500],
            ], '0812');
            $this->assertSame(12000, $rx['total']);
            $this->assertSame('received', $rx['status']);

            try {
                $svc->validatePrescription($rx['prescription_id'], 'cashier', 'Kasir');
                $this->fail('Kasir tidak boleh validasi resep.');
            } catch (\RuntimeException $e) {
                $this->assertSame('PHARMACIST_REQUIRED', $e->getMessage());
            }
            $this->assertSame('validated', $svc->validatePrescription($rx['prescription_id'], 'pharmacist', 'Apt Rina'));

            $dispensed = $svc->dispense($rx['prescription_id'], 'pharmacist', 'Apt Rina', '2026-12-19');
            $this->assertSame('dispensed', $dispensed['status']);
            $this->assertCount(2, $dispensed['allocations']);
            $this->assertSame('B-EARLY', $dispensed['allocations'][0]['batch_number']);
            $this->assertSame(3.0, $dispensed['allocations'][0]['quantity']);
            $this->assertSame('B-LATE', $dispensed['allocations'][1]['batch_number']);
            $this->assertSame(5.0, $dispensed['allocations'][1]['quantity']);
            // FEFO: B-EARLY habis, B-LATE sisa 2, batch expired tidak tersentuh.
            $this->assertSame(0.0, (float) DB::connection('product_tenant')->table('medicine_batches')->where('batch_number', 'B-EARLY')->value('quantity'));
            $this->assertSame(2.0, (float) DB::connection('product_tenant')->table('medicine_batches')->where('batch_number', 'B-LATE')->value('quantity'));
            $this->assertSame(10.0, (float) DB::connection('product_tenant')->table('medicine_batches')->where('batch_number', 'B-EXP')->value('quantity'));
            $this->assertSame(2, DB::connection('product_tenant')->table('dispensing_logs')->where('prescription_id', $rx['prescription_id'])->count());

            // Batch mendekati kedaluwarsa terdeteksi; stok kurang rollback (status tetap validated, tanpa log).
            $svc->addBatch($medicineId, 'B-SOON', '2027-01-05', 4, 600);
            $soon = $svc->expiringSoon($outletId, '2026-12-19', 30);
            $this->assertCount(1, $soon);
            $this->assertSame('B-SOON', $soon[0]['batch_number']);

            $rx2 = $svc->createPrescription($outletId, 'Budi', null, [
                ['medicine_id' => $medicineId, 'medicine_name' => 'Paracetamol 500mg', 'quantity' => 999, 'unit_price' => 1500],
            ]);
            $svc->validatePrescription($rx2['prescription_id'], 'pharmacist', 'Apt Rina');
            try {
                $svc->dispense($rx2['prescription_id'], 'pharmacist', 'Apt Rina', '2026-12-19');
                $this->fail('Stok kurang harus ditolak.');
            } catch (\RuntimeException $e) {
                $this->assertSame('STOCK_INSUFFICIENT', $e->getMessage());
            }
            $this->assertSame('validated', DB::connection('product_tenant')->table('prescriptions')->where('id', $rx2['prescription_id'])->value('status'));
            $this->assertSame(2, DB::connection('product_tenant')->table('dispensing_logs')->count());
            $this->assertSame(4.0, (float) DB::connection('product_tenant')->table('medicine_batches')->where('batch_number', 'B-SOON')->value('quantity'));
        } finally {
            $manager->restore();
        }
    }

    /** @return array{0:\App\Models\Saas\Tenant,1:ProductTenantProvisioner,2:ProductTenantDatabaseManager} */
    private function context(): array
    {
        app(ProductRegistryService::class)->ensureDefaults();

        return [
            $this->makeTenant('toko_vert_'.substr(md5((string) random_int(1, 999999)), 0, 6)),
            app(ProductTenantProvisioner::class),
            app(ProductTenantDatabaseManager::class),
        ];
    }
}
