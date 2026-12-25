<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\VerticalEventPublisher;
use App\Support\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use SaasCore\PosCore\Vertical\ApotekService;
use SaasCore\PosCore\Vertical\BengkelService;
use SaasCore\PosCore\Vertical\LaundryService;
use SaasCore\PosCore\Vertical\RestoService;

/**
 * API operasional 4 produk vertikal di atas database Product Tenant terisolasi.
 *
 * Autentikasi memakai token tenant existing (`auth:api` + `X-Tenant-Slug`) dan
 * middleware EnsureCoreTenant; otorisasi produk memakai entitlement/langganan
 * aplikasi. Setiap request mengaktifkan koneksi `product_tenant` sementara.
 */
class VerticalController extends Controller
{
    private const PRODUCTS = ['pos-resto', 'pos-bengkel', 'pos-laundry', 'pos-apotek'];

    public function summary(Request $request, string $product): JsonResponse
    {
        return $this->run($request, $product, function (PDO $pdo) use ($product) {
            $outletId = $this->outletId($pdo, $product, null);
            $tables = [
                'pos-resto' => ['resto_tables', 'menu_items', 'resto_orders', 'kitchen_tickets'],
                'pos-bengkel' => ['customers', 'vehicles', 'spare_parts', 'work_orders'],
                'pos-laundry' => ['customers', 'laundry_services', 'laundry_orders', 'laundry_pickups'],
                'pos-apotek' => ['medicines', 'medicine_batches', 'prescriptions', 'dispensing_logs'],
            ][$product] ?? [];
            $counts = [];
            foreach ($tables as $table) {
                $counts[$table] = (int) $pdo->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
            }

            return ['product' => $product, 'outlet_id' => $outletId, 'counts' => $counts];
        });
    }

    // ── POS RestO ────────────────────────────────────────────────────────────

    public function restoMenu(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-resto', function (PDO $pdo) {
            $stmt = $pdo->query('SELECT mi.*, mc.name AS category_name FROM menu_items mi LEFT JOIN menu_categories mc ON mc.id = mi.menu_category_id ORDER BY mi.id DESC LIMIT 200');

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        });
    }

    public function restoTables(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-resto', fn (PDO $pdo) => $pdo->query('SELECT * FROM resto_tables ORDER BY area ASC, code ASC')->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function restoTableStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:190',
            'area' => 'nullable|string|max:80',
            'capacity' => 'nullable|integer|min:1|max:100',
        ]);

        return $this->run($request, 'pos-resto', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-resto', $data['outlet_id'] ?? null);
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO resto_tables (outlet_id, code, name, area, capacity, status, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, $data['code'], $data['name'], $data['area'] ?? null, (int) ($data['capacity'] ?? 4), 'available', 1, $now, $now]);
            $id = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM resto_tables WHERE id = ?');
            $stmt->execute([$id]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }, 201);
    }

    public function restoOrders(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-resto', fn (PDO $pdo) => $pdo->query('SELECT * FROM resto_orders ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function restoMenuStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'name' => 'required|string|max:190',
            'sku' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|integer|min:0',
            'station' => 'nullable|string|max:60',
            'category_name' => 'nullable|string|max:120',
        ]);

        return $this->run($request, 'pos-resto', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-resto', $data['outlet_id'] ?? null);
            $catStmt = $pdo->prepare('SELECT id FROM menu_categories WHERE outlet_id = ? AND name = ? LIMIT 1');
            $catStmt->execute([$outletId, $data['category_name'] ?? 'Umum']);
            $categoryId = $catStmt->fetchColumn();
            $now = gmdate('Y-m-d H:i:s');
            if (! $categoryId) {
                $pdo->prepare('INSERT INTO menu_categories (outlet_id, name, sort_order, active, created_at, updated_at) VALUES (?,?,?,?,?,?)')
                    ->execute([$outletId, $data['category_name'] ?? 'Umum', 0, 1, $now, $now]);
                $categoryId = (int) $pdo->lastInsertId();
            }
            $sku = trim((string) ($data['sku'] ?? '')) ?: 'MI-'.strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO menu_items (outlet_id, menu_category_id, sku, name, description, price, station, available, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, (int) $categoryId, $sku, $data['name'], $data['description'] ?? null, (int) $data['price'], $data['station'] ?? null, 1, $now, $now]);
            $id = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = ?');
            $stmt->execute([$id]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }, 201);
    }

    public function restoOrderStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'table_id' => 'nullable|integer|min:1',
            'guests' => 'nullable|integer|min:1|max:100',
            'order_type' => 'nullable|in:dine_in,takeaway,delivery',
            'items' => 'required|array|min:1|max:100',
            'items.*.menu_item_id' => 'nullable|integer|min:1',
            'items.*.name' => 'required|string|max:190',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.notes' => 'nullable|string|max:500',
            'items.*.station' => 'nullable|string|max:60',
        ]);

        return $this->run($request, 'pos-resto', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-resto', $data['outlet_id'] ?? null);
            if (! empty($data['table_id'])) {
                $check = $pdo->prepare('SELECT COUNT(*) FROM resto_tables WHERE id = ? AND outlet_id = ? AND active = 1');
                $check->execute([$data['table_id'], $outletId]);
                if ((int) $check->fetchColumn() < 1) {
                    throw new \RuntimeException('TABLE_NOT_FOUND');
                }
            }
            $service = new RestoService($pdo);
            $items = array_map(fn ($i) => [
                'menu_item_id' => $i['menu_item_id'] ?? null, 'name' => $i['name'], 'quantity' => $i['quantity'],
                'unit_price' => (int) $i['unit_price'], 'notes' => $i['notes'] ?? null, 'station' => $i['station'] ?? null,
            ], $data['items']);

            return $service->openOrder($outletId, $data['table_id'] ?? null, $items, (int) ($data['guests'] ?? 1), $data['order_type'] ?? 'dine_in');
        }, 201);
    }

    public function restoOrderTransition(Request $request, int $order): JsonResponse
    {
        $data = $request->validate(['status' => 'required|in:confirmed,preparing,ready,served,paid,cancelled']);

        return $this->run($request, 'pos-resto', fn (PDO $pdo) => [
            'order_id' => $order,
            'status' => (new RestoService($pdo))->transitionOrder($order, $data['status']),
        ]);
    }

    public function restoOrderPay(Request $request, int $order): JsonResponse
    {
        $data = $request->validate(['paid_amount' => 'required|integer|min:0']);

        return $this->run($request, 'pos-resto', function (PDO $pdo) use ($order, $data) {
            $res = (new RestoService($pdo))->payOrder($order, (int) $data['paid_amount']);
            app(VerticalEventPublisher::class)->restoPaid($pdo, $order);

            return $res;
        });
    }

    public function restoKitchenTransition(Request $request, int $ticket): JsonResponse
    {
        $data = $request->validate(['status' => 'required|in:firing,preparing,ready,served,cancelled']);

        return $this->run($request, 'pos-resto', fn (PDO $pdo) => [
            'ticket_id' => $ticket,
            'status' => (new RestoService($pdo))->transitionKitchen($ticket, $data['status']),
        ]);
    }

    // ── POS Bengkel ──────────────────────────────────────────────────────────

    public function bengkelWorkOrders(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-bengkel', fn (PDO $pdo) => $pdo->query(
            'SELECT wo.*, c.name AS customer_name, c.phone, v.plate_number, v.brand, v.model
             FROM work_orders wo
             JOIN customers c ON c.id = wo.customer_id
             JOIN vehicles v ON v.id = wo.vehicle_id
             ORDER BY wo.id DESC LIMIT 50'
        )->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function bengkelWorkOrderStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'customer_name' => 'required|string|max:190',
            'phone' => 'required|string|max:40',
            'plate_number' => 'required|string|max:30',
            'brand' => 'required|string|max:80',
            'discount' => 'nullable|integer|min:0',
            'tax_percent' => 'nullable|integer|min:0|max:100',
            'items' => 'required|array|min:1|max:100',
            'items.*.type' => 'nullable|in:labor,part',
            'items.*.name' => 'required|string|max:190',
            'items.*.price' => 'required|integer|min:0',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.spare_part_id' => 'nullable|integer|min:1',
        ]);

        return $this->run($request, 'pos-bengkel', function (PDO $pdo) use ($data) {
            $branchId = $this->outletId($pdo, 'pos-bengkel', $data['outlet_id'] ?? null);

            return (new BengkelService($pdo))->openWorkOrder(
                $branchId, $data['customer_name'], $data['phone'], $data['plate_number'], $data['brand'],
                $data['items'], (int) ($data['discount'] ?? 0), (int) ($data['tax_percent'] ?? 11)
            );
        }, 201);
    }

    public function bengkelWorkOrderAddItem(Request $request, int $workOrder): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:labor,part',
            'name' => 'required|string|max:190',
            'qty' => 'required|integer|min:1',
            'unit_price' => 'required|integer|min:0',
            'spare_part_id' => 'nullable|integer|min:1',
        ]);

        return $this->run($request, 'pos-bengkel', fn (PDO $pdo) => (new BengkelService($pdo))->addItem(
            $workOrder, $data['type'], $data['name'], (int) $data['qty'], (int) $data['unit_price'], $data['spare_part_id'] ?? null
        ), 201);
    }

    public function bengkelWorkOrderTransition(Request $request, int $workOrder): JsonResponse
    {
        $data = $request->validate(['status' => 'required|in:estimated,approved,rejected,cancelled,in_progress,qc,rework,completed,invoiced,paid']);

        return $this->run($request, 'pos-bengkel', function (PDO $pdo) use ($workOrder, $data, $request) {
            $next = (new BengkelService($pdo))->transition($workOrder, $data['status'], $request->user()?->name);
            if ($next === 'invoiced') {
                app(VerticalEventPublisher::class)->bengkelInvoiced($pdo, $workOrder);
            }

            return ['work_order_id' => $workOrder, 'status' => $next];
        });
    }

    // ── POS Laundry ──────────────────────────────────────────────────────────

    public function laundryServices(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-laundry', fn (PDO $pdo) => $pdo->query('SELECT * FROM laundry_services ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function laundryOrders(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-laundry', fn (PDO $pdo) => $pdo->query('SELECT * FROM laundry_orders ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function laundryServiceStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'code' => 'required|string|max:60',
            'name' => 'required|string|max:190',
            'type' => 'required|in:weight,unit,package',
            'price' => 'required|integer|min:0',
            'estimated_hours' => 'nullable|integer|min:1|max:720',
        ]);

        return $this->run($request, 'pos-laundry', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-laundry', $data['outlet_id'] ?? null);
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO laundry_services (outlet_id, code, name, type, price, estimated_hours, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, $data['code'], $data['name'], $data['type'], (int) $data['price'], (int) ($data['estimated_hours'] ?? 24), 1, $now, $now]);
            $id = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM laundry_services WHERE id = ?');
            $stmt->execute([$id]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }, 201);
    }

    public function laundryOrderStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'customer_id' => 'nullable|integer|min:1',
            'express' => 'nullable|boolean',
            'deposit' => 'nullable|integer|min:0',
            'pickup_delivery' => 'nullable|boolean',
            'address' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:100',
            'items.*.laundry_service_id' => 'nullable|integer|min:1',
            'items.*.name' => 'required|string|max:190',
            'items.*.type' => 'nullable|in:weight,unit,package',
            'items.*.price' => 'required|integer|min:0',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        return $this->run($request, 'pos-laundry', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-laundry', $data['outlet_id'] ?? null);
            if (! empty($data['customer_id'])) {
                $check = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE id = ? AND outlet_id = ?');
                $check->execute([$data['customer_id'], $outletId]);
                if ((int) $check->fetchColumn() < 1) {
                    throw new \RuntimeException('CUSTOMER_NOT_FOUND');
                }
            }
            $items = array_map(fn ($i) => [
                'laundry_service_id' => $i['laundry_service_id'] ?? null, 'name' => $i['name'],
                'type' => $i['type'] ?? 'weight', 'price' => (int) $i['price'], 'qty' => $i['qty'], 'notes' => $i['notes'] ?? null,
            ], $data['items']);

            return (new LaundryService($pdo))->createOrder(
                $outletId, isset($data['customer_id']) ? (int) $data['customer_id'] : null, $items,
                (bool) ($data['express'] ?? false), (int) ($data['deposit'] ?? 0),
                (bool) ($data['pickup_delivery'] ?? false), $data['address'] ?? null
            );
        }, 201);
    }

    public function laundryOrderTransition(Request $request, int $order): JsonResponse
    {
        $data = $request->validate(['status' => 'required|in:washing,drying,ironing,packing,qc,rewash,ready,delivered,picked_up,paid,cancelled']);

        return $this->run($request, 'pos-laundry', function (PDO $pdo) use ($order, $data, $request) {
            $next = (new LaundryService($pdo))->transition($order, $data['status'], $request->user()?->name);
            if (in_array($next, ['delivered', 'picked_up', 'paid'], true)) {
                app(VerticalEventPublisher::class)->laundryCompleted($pdo, $order);
            }

            return ['order_id' => $order, 'status' => $next];
        });
    }

    public function laundryPickupStore(Request $request, int $order): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:pickup,delivery',
            'courier_name' => 'nullable|string|max:120',
            'scheduled_at' => 'nullable|date',
            'address' => 'nullable|string|max:500',
        ]);

        return $this->run($request, 'pos-laundry', fn (PDO $pdo) => [
            'pickup_id' => (new LaundryService($pdo))->schedulePickup($order, $data['type'], $data['courier_name'] ?? null, $data['scheduled_at'] ?? null, $data['address'] ?? null),
        ], 201);
    }

    // ── POS Apotek ───────────────────────────────────────────────────────────

    public function apotekMedicines(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-apotek', fn (PDO $pdo) => $pdo->query('SELECT * FROM medicines ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function apotekBatches(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-apotek', fn (PDO $pdo) => $pdo->query(
            'SELECT b.*, m.name AS medicine_name, m.sku FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id ORDER BY b.expired_date ASC, b.id ASC LIMIT 200'
        )->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function apotekPrescriptions(Request $request): JsonResponse
    {
        return $this->run($request, 'pos-apotek', fn (PDO $pdo) => $pdo->query('SELECT * FROM prescriptions ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    public function apotekExpiring(Request $request): JsonResponse
    {
        $data = $request->validate([
            'days' => 'nullable|integer|min:1|max:365',
            'today' => 'nullable|date_format:Y-m-d',
            'outlet_id' => 'nullable|integer|min:1',
        ]);

        return $this->run($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-apotek', $data['outlet_id'] ?? null);

            return (new ApotekService($pdo))->expiringSoon($outletId, $data['today'] ?? gmdate('Y-m-d'), (int) ($data['days'] ?? 30));
        });
    }

    public function apotekMedicineStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'sku' => 'required|string|max:60',
            'name' => 'required|string|max:190',
            'generic_name' => 'nullable|string|max:190',
            'category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:30',
            'price' => 'required|integer|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'is_controlled' => 'nullable|boolean',
        ]);

        return $this->run($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-apotek', $data['outlet_id'] ?? null);
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO medicines (outlet_id, sku, name, generic_name, category, unit, price, min_stock, is_controlled, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $outletId, $data['sku'], $data['name'], $data['generic_name'] ?? null, $data['category'] ?? null,
                    $data['unit'] ?? 'tablet', (int) $data['price'], (float) ($data['min_stock'] ?? 0),
                    (bool) ($data['is_controlled'] ?? false) ? 1 : 0, 1, $now, $now,
                ]);
            $id = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM medicines WHERE id = ?');
            $stmt->execute([$id]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }, 201);
    }

    public function apotekBatchStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'medicine_id' => 'required|integer|min:1',
            'batch_number' => 'required|string|max:80',
            'expired_date' => 'required|date_format:Y-m-d',
            'quantity' => 'required|numeric|min:0.001',
            'cost_price' => 'nullable|integer|min:0',
            'received_at' => 'nullable|date_format:Y-m-d',
        ]);

        return $this->run($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $check = $pdo->prepare('SELECT COUNT(*) FROM medicines WHERE id = ?');
            $check->execute([$data['medicine_id']]);
            if ((int) $check->fetchColumn() < 1) {
                throw new \RuntimeException('MEDICINE_NOT_FOUND');
            }
            $batchId = (new ApotekService($pdo))->addBatch(
                (int) $data['medicine_id'], $data['batch_number'], $data['expired_date'], (float) $data['quantity'],
                (int) ($data['cost_price'] ?? 0), $data['received_at'] ?? null
            );
            $stmt = $pdo->prepare('SELECT * FROM medicine_batches WHERE id = ?');
            $stmt->execute([$batchId]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $batchId];
        }, 201);
    }

    public function apotekPrescriptionStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|min:1',
            'patient_name' => 'required|string|max:190',
            'patient_phone' => 'nullable|string|max:40',
            'doctor_name' => 'nullable|string|max:150',
            'items' => 'required|array|min:1|max:100',
            'items.*.medicine_id' => 'nullable|integer|min:1',
            'items.*.medicine_name' => 'required|string|max:190',
            'items.*.dosage' => 'nullable|string|max:120',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|integer|min:0',
        ]);

        return $this->run($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-apotek', $data['outlet_id'] ?? null);

            return (new ApotekService($pdo))->createPrescription(
                $outletId, $data['patient_name'], $data['doctor_name'] ?? null, $data['items'], $data['patient_phone'] ?? null
            );
        }, 201);
    }

    public function apotekPrescriptionValidate(Request $request, int $prescription): JsonResponse
    {
        $user = $request->user();
        $role = (string) ($user->role ?? '');
        $actor = (string) ($user->name ?? 'user');

        return $this->run($request, 'pos-apotek', function (PDO $pdo) use ($prescription, $role, $actor) {
            $svc = new ApotekService($pdo);
            $status = $svc->validatePrescription($prescription, $role, $actor);

            return [
                'prescription_id' => $prescription,
                'status' => $status,
                'interaction_warnings' => $svc->prescriptionWarnings($prescription),
            ];
        });
    }

    public function apotekPrescriptionDispense(Request $request, int $prescription): JsonResponse
    {
        $data = $request->validate(['today' => 'nullable|date_format:Y-m-d']);
        $user = $request->user();

        return $this->run($request, 'pos-apotek', function (PDO $pdo) use ($prescription, $user, $data) {
            $res = (new ApotekService($pdo))->dispense(
                $prescription, (string) ($user->role ?? ''), (string) ($user->name ?? 'user'), $data['today'] ?? gmdate('Y-m-d')
            );
            app(VerticalEventPublisher::class)->apotekDispensed($pdo, $prescription);

            return $res;
        });
    }

    /**
     * Eksekusi aman: validasi produk/entitlement/parent ProductTenant, switch DB
     * produk, jalankan operasi, lalu kembalikan koneksi central.
     */
    private function run(Request $request, string $product, callable $fn, int $status = 200): JsonResponse
    {
        if (! in_array($product, self::PRODUCTS, true)) {
            return response()->json(['message' => 'Produk vertikal tidak dikenal.', 'code' => 'PRODUCT_NOT_FOUND'], 404);
        }
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        if (! $tenant instanceof Tenant) {
            return response()->json(['message' => 'Konteks tenant diperlukan.', 'code' => 'TENANT_REQUIRED'], 400);
        }
        $productModel = Product::where('slug', $product)->first();
        if (! $productModel) {
            return response()->json(['message' => 'Produk belum terdaftar di registry.', 'code' => 'PRODUCT_NOT_FOUND'], 404);
        }
        $user = $request->user();
        if ($user && method_exists($user, 'canAccessProduct') && ! $user->canAccessProduct($product)) {
            return response()->json([
                'message' => 'Akun Anda tidak memiliki akses ke aplikasi ini.',
                'code' => 'PRODUCT_FORBIDDEN',
            ], 403);
        }
        if (! app(EntitlementService::class)->hasProduct($tenant, $product)) {
            return response()->json(['message' => 'Produk belum aktif/berlangganan untuk tenant ini.', 'code' => 'PRODUCT_NOT_ENTITLED'], 403);
        }
        $productTenant = ProductTenant::where('tenant_id', $tenant->getKey())
            ->where('product_id', $productModel->getKey())->first();
        if (! $productTenant) {
            return response()->json(['message' => 'Database produk belum diprovisioning. Jalankan provisioning product tenant.', 'code' => 'PRODUCT_TENANT_NOT_PROVISIONED'], 409);
        }
        if ($productTenant->status !== 'active') {
            return response()->json([
                'message' => 'Database produk belum aktif (status: '.$productTenant->status.').',
                'code' => 'PRODUCT_TENANT_NOT_ACTIVE',
            ], 409);
        }

        $manager = app(ProductTenantDatabaseManager::class);
        $manager->use($productTenant);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $data = $fn($pdo, $tenant, $request);

            return response()->json(['data' => $data], $status);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\PDOException $e) {
            return response()->json(['message' => 'Operasi database ditolak (kemungkinan data duplikat/tidak valid).', 'code' => 'DB_CONSTRAINT'], 409);
        } catch (\RuntimeException $e) {
            $code = $e->getMessage();
            $http = str_contains($code, 'NOT_FOUND') ? 404
                : ((str_starts_with($code, 'INVALID_') || in_array($code, [
                    'PAYMENT_INSUFFICIENT', 'STOCK_INSUFFICIENT', 'PHARMACIST_REQUIRED', 'WORK_ORDER_LOCKED',
                    'PRESCRIPTION_EMPTY', 'MEDICINE_REQUIRED', 'BATCH_STOCK_RACE',
                ], true)) ? 422 : 500);

            return response()->json(['message' => $code, 'code' => $code], $http);
        } finally {
            $manager->restore();
        }
    }

    private function outletId(PDO $pdo, string $product, mixed $requested): int
    {
        $table = $product === 'pos-bengkel' ? 'branches' : 'outlets';
        $id = (int) $requested;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT id FROM '.$table.' WHERE id = ? AND active = 1');
            $stmt->execute([$id]);
            if (! $stmt->fetchColumn()) {
                throw new \RuntimeException('OUTLET_NOT_FOUND');
            }

            return $id;
        }
        $id = (int) $pdo->query('SELECT id FROM '.$table.' WHERE active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($id < 1) {
            throw new \RuntimeException('OUTLET_NOT_FOUND');
        }

        return $id;
    }
}
