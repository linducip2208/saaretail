<?php

namespace App\Http\Controllers;

use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\VerticalEventPublisher;
use App\Support\Saas\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PDO;
use SaasCore\PosCore\Vertical\ApotekService;
use SaasCore\PosCore\Vertical\BengkelService;
use SaasCore\PosCore\Vertical\LaundryService;
use SaasCore\PosCore\Vertical\RestoService;

/**
 * UI operasional 4 produk vertikal di panel tenant (/app/workspace/vertical/{product}).
 * Memakai sesi web tenant existing; operasi dijalankan di database Product Tenant terisolasi
 * lewat service domain PosCore, lalu koneksi dikembalikan ke tenant/central.
 */
class TenantVerticalController extends Controller
{
    private const PRODUCTS = ['pos-resto', 'pos-bengkel', 'pos-laundry', 'pos-apotek'];

    /** @var array<string,string> */
    private const LABELS = [
        'pos-resto' => 'POS RestO', 'pos-bengkel' => 'POS Bengkel',
        'pos-laundry' => 'POS Laundry', 'pos-apotek' => 'POS Apotek',
    ];

    public function show(Request $request, string $product): View
    {
        abort_unless(in_array($product, self::PRODUCTS, true), 404);
        [$tenant, $pt, $manager] = $this->resolve($request, $product);
        $data = [];
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $outletId = $this->outletId($pdo, $product);
            $data = $this->pageData($pdo, $product, $outletId);
        } finally {
            $manager->restore();
        }

        return view('app.pages.workspace-vertical', array_merge($data, [
            'product' => $product,
            'productLabel' => self::LABELS[$product],
            'tenant' => $tenant,
            'productTenant' => $pt,
            'outletId' => $outletId,
        ]));
    }

    // ── POS RestO ────────────────────────────────────────────────────────────

    public function restoTableStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:30', 'name' => 'required|string|max:190',
            'area' => 'nullable|string|max:80', 'capacity' => 'nullable|integer|min:1|max:100',
        ]);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-resto');
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO resto_tables (outlet_id, code, name, area, capacity, status, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, $data['code'], $data['name'], $data['area'] ?? null, (int) ($data['capacity'] ?? 4), 'available', 1, $now, $now]);

            return 'Meja '.$data['code'].' ditambahkan.';
        });
    }

    public function restoMenuStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:190', 'price' => 'required|integer|min:0',
            'station' => 'nullable|string|max:60', 'category_name' => 'nullable|string|max:120',
        ]);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-resto');
            $now = gmdate('Y-m-d H:i:s');
            $cat = $pdo->prepare('SELECT id FROM menu_categories WHERE outlet_id = ? AND name = ? LIMIT 1');
            $cat->execute([$outletId, $data['category_name'] ?? 'Umum']);
            $catId = $cat->fetchColumn();
            if (! $catId) {
                $pdo->prepare('INSERT INTO menu_categories (outlet_id, name, sort_order, active, created_at, updated_at) VALUES (?,?,?,?,?,?)')
                    ->execute([$outletId, $data['category_name'] ?? 'Umum', 0, 1, $now, $now]);
                $catId = (int) $pdo->lastInsertId();
            }
            $sku = 'MI-'.strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO menu_items (outlet_id, menu_category_id, sku, name, price, station, available, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, (int) $catId, $sku, $data['name'], (int) $data['price'], $data['station'] ?? null, 1, $now, $now]);

            return 'Menu '.$data['name'].' ditambahkan.';
        });
    }

    public function restoOrderStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'table_id' => 'nullable|integer|min:1', 'guests' => 'nullable|integer|min:1|max:100',
            'menu_item_id' => 'required|integer|min:1', 'quantity' => 'required|numeric|min:0.01|max:1000',
        ]);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-resto');
            if ($data['table_id'] ?? null) {
                $chk = $pdo->prepare('SELECT COUNT(*) FROM resto_tables WHERE id = ? AND outlet_id = ? AND active = 1');
                $chk->execute([$data['table_id'], $outletId]);
                if ((int) $chk->fetchColumn() < 1) {
                    throw new \RuntimeException('TABLE_NOT_FOUND');
                }
            }
            $menu = $pdo->prepare('SELECT id, name, price, station FROM menu_items WHERE id = ? AND outlet_id = ? AND available = 1');
            $menu->execute([$data['menu_item_id'], $outletId]);
            $item = $menu->fetch(PDO::FETCH_ASSOC);
            if (! $item) {
                throw new \RuntimeException('MENU_NOT_FOUND');
            }
            $order = (new RestoService($pdo))->openOrder(
                $outletId, $data['table_id'] ?? null,
                [['menu_item_id' => (int) $item['id'], 'name' => (string) $item['name'], 'quantity' => (float) $data['quantity'], 'unit_price' => (int) $item['price'], 'station' => $item['station'] ?? null]],
                (int) ($data['guests'] ?? 1)
            );

            return 'Order '.$order['number'].' dibuat. Total Rp'.number_format($order['total']).'.';
        });
    }

    public function restoOrderTransition(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:confirmed,preparing,ready,served,paid,cancelled']);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo) use ($order, $data) {
            $next = (new RestoService($pdo))->transitionOrder($order, $data['status']);

            return 'Status order #'.$order.' menjadi '.$next.'.';
        });
    }

    public function restoOrderPay(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate(['paid_amount' => 'required|integer|min:0']);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo) use ($order, $data) {
            $res = (new RestoService($pdo))->payOrder($order, (int) $data['paid_amount']);
            app(VerticalEventPublisher::class)->restoPaid($pdo, $order);

            return 'Order #'.$order.' lunas. Dibayar Rp'.number_format($res['paid_total']).'.';
        });
    }

    public function restoKitchenTransition(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:firing,preparing,ready,served,cancelled']);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo) use ($ticket, $data) {
            $next = (new RestoService($pdo))->transitionKitchen($ticket, $data['status']);

            return 'Tiket dapur #'.$ticket.' menjadi '.$next.'.';
        });
    }

    public function restoTableQr(Request $request, int $table)
    {
        $this->resolve($request, 'pos-resto');
        // Ambil ulang product tenant untuk dipakai di URL publik & query tabel.
        $tenant = \App\Support\Saas\TenantContext::get() ?? $request->attributes->get('tenant');
        $model = Product::where('slug', 'pos-resto')->first();
        $pt = $model ? \App\Models\Saas\ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $model->getKey())->first() : null;
        abort_unless($pt, 409);
        $manager = app(\App\Services\Saas\ProductTenantDatabaseManager::class);
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $stmt = $pdo->prepare('SELECT * FROM resto_tables WHERE id = ?');
            $stmt->execute([$table]);
            $tableRow = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($tableRow, 404);
        } finally {
            $manager->restore();
        }
        $orderUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.resto', now()->addDays(7), [
            'productTenant' => $pt->slug, 'table' => $table,
        ]);
        $qr = app(\App\Services\QrCodeService::class);

        return view('vertical-public.resto-qr', [
            'tenantName' => $tenant->company_name,
            'table' => $tableRow,
            'orderUrl' => $orderUrl,
            'qrSvg' => $qr->svg($orderUrl, 6),
            'qrDataUri' => $qr->svgDataUri($orderUrl, 6),
        ]);
    }

    public function restoReservationStatus(Request $request, int $reservation): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:seated,cancelled,no_show']);

        return $this->withProduct($request, 'pos-resto', function (PDO $pdo, $pt = null) use ($reservation, $data) {
            $stmt = $pdo->prepare('SELECT customer_name, phone, email, reserved_at FROM reservations WHERE id = ?');
            $stmt->execute([$reservation]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $next = (new RestoService($pdo))->updateReservationStatus($reservation, $data['status']);
            if ($pt && $row) {
                $labels = ['seated' => 'Anda sudah kami catat duduk. Selamat menikmati hidangan Anda.', 'cancelled' => 'Reservasi Anda telah dibatalkan.', 'no_show' => 'Reservasi ditandai tidak hadir.'];
                app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
                    $pt, $row['phone'] ?? null, 'vertical.resto.reservation_status',
                    'Update reservasi meja',
                    'Halo '.($row['customer_name'] ?? 'Pelanggan').', reservasi meja '.($row['reserved_at'] ?? '').': '.($labels[$next] ?? $next),
                    ['reservation_id' => $reservation, 'status' => $next],
                    $row['email'] ?? null
                );
            }

            return 'Reservasi #'.$reservation.' menjadi '.$next.'.';
        });
    }

    // ── POS Bengkel ──────────────────────────────────────────────────────────

    public function bengkelWorkOrderStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:190', 'phone' => 'required|string|max:40',
            'plate_number' => 'required|string|max:30', 'brand' => 'required|string|max:80',
            'labor_name' => 'required|string|max:190', 'labor_price' => 'required|integer|min:0',
            'part_name' => 'nullable|string|max:190', 'part_price' => 'nullable|integer|min:0', 'part_qty' => 'nullable|integer|min:1|max:100',
        ]);

        return $this->withProduct($request, 'pos-bengkel', function (PDO $pdo) use ($data) {
            $branchId = $this->outletId($pdo, 'pos-bengkel');
            $items = [['type' => 'labor', 'name' => $data['labor_name'], 'price' => (int) $data['labor_price'], 'qty' => 1]];
            if (! empty($data['part_name']) && isset($data['part_price'])) {
                $items[] = ['type' => 'part', 'name' => $data['part_name'], 'price' => (int) $data['part_price'], 'qty' => (int) ($data['part_qty'] ?? 1)];
            }
            $wo = (new BengkelService($pdo))->openWorkOrder($branchId, $data['customer_name'], $data['phone'], $data['plate_number'], $data['brand'], $items);

            return 'Work order '.$wo['number'].' dibuat. Estimasi Rp'.number_format($wo['total']).'.';
        });
    }

    public function bengkelAddItem(Request $request, int $workOrder): RedirectResponse
    {
        $data = $request->validate([
            'type' => 'required|in:labor,part', 'name' => 'required|string|max:190',
            'qty' => 'required|integer|min:1|max:1000', 'unit_price' => 'required|integer|min:0',
        ]);

        return $this->withProduct($request, 'pos-bengkel', function (PDO $pdo) use ($workOrder, $data) {
            $res = (new BengkelService($pdo))->addItem($workOrder, $data['type'], $data['name'], (int) $data['qty'], (int) $data['unit_price']);

            return 'Item ditambahkan. Estimasi work order Rp'.number_format($res['estimated_total']).'.';
        });
    }

    public function bengkelTransition(Request $request, int $workOrder): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:estimated,approved,rejected,cancelled,in_progress,qc,rework,completed,invoiced,paid']);

        return $this->withProduct($request, 'pos-bengkel', function (PDO $pdo, $pt = null) use ($workOrder, $data, $request) {
            $next = (new BengkelService($pdo))->transition($workOrder, $data['status'], auth()->user()?->name);
            if ($next === 'invoiced') {
                app(VerticalEventPublisher::class)->bengkelInvoiced($pdo, $workOrder);
            }
            if ($pt) {
                $this->notifyBengkelStatus($pdo, $pt, $workOrder, $next);
            }

            return 'Work order #'.$workOrder.' menjadi '.$next.'.';
        });
    }

    public function bengkelBookingQr(Request $request)
    {
        [$tenant, $pt] = $this->resolve($request, 'pos-bengkel');
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel.booking', now()->addDays(30), [
            'productTenant' => $pt->slug,
        ]);

        return $this->qrLinkView($tenant->company_name, 'Booking Servis Online', 'Scan untuk mengisi form booking servis kendaraan Anda.', $url);
    }

    public function bengkelWorkOrderQr(Request $request, int $workOrder)
    {
        [$tenant, $pt, $manager] = $this->resolve($request, 'pos-bengkel');
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $stmt = $pdo->prepare('SELECT id, number FROM work_orders WHERE id = ?');
            $stmt->execute([$workOrder]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($row, 404);
        } finally {
            $manager->restore();
        }
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel', now()->addDays(7), [
            'productTenant' => $pt->slug, 'workOrder' => $workOrder,
        ]);

        return $this->qrLinkView($tenant->company_name, 'Persetujuan Servis '.$row['number'], 'Scan untuk menyetujui atau menolak estimasi perbaikan.', $url);
    }

    private function qrLinkView(string $tenantName, string $title, string $subtitle, string $url): View
    {
        return view('vertical-public.link-qr', [
            'tenantName' => $tenantName,
            'title' => $title,
            'subtitle' => $subtitle,
            'url' => $url,
            'qrDataUri' => app(\App\Services\QrCodeService::class)->svgDataUri($url, 6),
        ]);
    }

    public function bengkelBookingConfirm(Request $request, int $booking): RedirectResponse
    {
        return $this->withProduct($request, 'pos-bengkel', function (PDO $pdo, $pt = null) use ($booking) {
            $svc = new BengkelService($pdo);
            $next = $svc->updateBookingStatus($booking, 'confirmed');
            if ($pt) {
                $stmt = $pdo->prepare('SELECT number, phone, email FROM service_bookings WHERE id = ?');
                $stmt->execute([$booking]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
                    $pt, (string) ($row['phone'] ?? ''), 'vertical.bengkel.booking_confirmed',
                    'Booking servis dikonfirmasi',
                    'Booking servis '.($row['number'] ?? '#'.$booking).' sudah dikonfirmasi. Silakan datang sesuai jadwal yang disepakati.',
                    ['booking_id' => $booking],
                    $row['email'] ?? null
                );
            }

            return 'Booking #'.$booking.' menjadi '.$next.'.';
        });
    }

    public function bengkelBookingCancel(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => 'nullable|string|max:500']);

        return $this->withProduct($request, 'pos-bengkel', function (PDO $pdo, $pt = null) use ($booking, $data) {
            $svc = new BengkelService($pdo);
            $next = $svc->updateBookingStatus($booking, 'cancelled', $data['reason'] ?? null);
            if ($pt) {
                $stmt = $pdo->prepare('SELECT number, phone, email FROM service_bookings WHERE id = ?');
                $stmt->execute([$booking]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
                    $pt, (string) ($row['phone'] ?? ''), 'vertical.bengkel.booking_cancelled',
                    'Booking servis dibatalkan',
                    'Booking servis '.($row['number'] ?? '#'.$booking).' dibatalkan.'.(! empty($data['reason']) ? ' Alasan: '.$data['reason'] : ''),
                    ['booking_id' => $booking],
                    $row['email'] ?? null
                );
            }

            return 'Booking #'.$booking.' dibatalkan.';
        });
    }

    public function bengkelBookingConvert(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate([
            'labor_name' => 'nullable|string|max:190',
            'labor_price' => 'nullable|integer|min:0',
        ]);

        return $this->withProduct($request, 'pos-bengkel', function (PDO $pdo, $pt = null) use ($booking, $data) {
            $items = [[
                'type' => 'labor',
                'name' => trim((string) ($data['labor_name'] ?? '')) ?: 'Jasa servis',
                'price' => (int) ($data['labor_price'] ?? 0),
                'qty' => 1,
            ]];
            $res = (new BengkelService($pdo))->convertBookingToWorkOrder($booking, $items);
            if ($pt) {
                $stmt = $pdo->prepare('SELECT number, phone, email FROM service_bookings WHERE id = ?');
                $stmt->execute([$booking]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
                    $pt, (string) ($row['phone'] ?? ''), 'vertical.bengkel.booking_converted',
                    'Work order servis dibuat',
                    'Booking '.($row['number'] ?? '#'.$booking).' sudah menjadi work order '.$res['number'].'. Kami akan mengirim estimasi untuk persetujuan Anda.',
                    ['booking_id' => $booking, 'work_order_id' => $res['work_order_id']],
                    $row['email'] ?? null
                );
            }

            return 'Booking #'.$booking.' dikonversi menjadi work order '.$res['number'].'.';
        });
    }

    private function notifyBengkelStatus(PDO $pdo, \App\Models\Saas\ProductTenant $pt, int $workOrderId, string $status): void
    {
        $stmt = $pdo->prepare('SELECT wo.number, wo.estimated_total, c.phone, c.email FROM work_orders wo JOIN customers c ON c.id = wo.customer_id WHERE wo.id = ?');
        $stmt->execute([$workOrderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (! $row || (empty($row['phone']) && empty($row['email']))) {
            return;
        }
        $labels = [
            'draft' => 'draft', 'estimated' => 'estimasi menunggu persetujuan', 'approved' => 'disetujui',
            'rejected' => 'ditolak', 'in_progress' => 'sedang dikerjakan', 'qc' => 'quality check',
            'rework' => 'perlu perbaikan ulang', 'completed' => 'selesai', 'invoiced' => 'siap dibayar',
            'paid' => 'lunas', 'cancelled' => 'dibatalkan',
        ];
        $label = $labels[$status] ?? $status;
        $number = (string) $row['number'];
        $body = "Halo, work order {$number} statusnya: {$label}.";
        $payload = ['work_order_id' => $workOrderId, 'number' => $number, 'status' => $status, 'estimated_total' => (int) $row['estimated_total']];
        $title = 'Update servis '.$number;
        if ($status === 'estimated') {
            $approvalUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel', now()->addDays(7), [
                'productTenant' => $pt->slug, 'workOrder' => $workOrderId,
            ]);
            $body .= ' Estimasi Rp'.number_format((int) $row['estimated_total']).".\nSetujui/tolak: {$approvalUrl}";
            $payload['approval_url'] = $approvalUrl;
            $title = 'Persetujuan estimasi servis '.$number;
        }
        app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify($pt, (string) ($row['phone'] ?? ''), 'vertical.bengkel.status_changed', $title, $body, $payload, $row['email'] ?? null);
    }

    // ── POS Laundry ──────────────────────────────────────────────────────────

    public function laundryServiceStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:60', 'name' => 'required|string|max:190',
            'type' => 'required|in:weight,unit,package', 'price' => 'required|integer|min:0',
            'estimated_hours' => 'nullable|integer|min:1|max:720',
        ]);

        return $this->withProduct($request, 'pos-laundry', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-laundry');
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO laundry_services (outlet_id, code, name, type, price, estimated_hours, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, $data['code'], $data['name'], $data['type'], (int) $data['price'], (int) ($data['estimated_hours'] ?? 24), 1, $now, $now]);

            return 'Layanan '.$data['name'].' ditambahkan.';
        });
    }

    public function laundryOrderStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'laundry_service_id' => 'required|integer|min:1', 'qty' => 'required|numeric|min:0.01|max:1000',
            'express' => 'nullable|boolean', 'deposit' => 'nullable|integer|min:0',
            'pickup_delivery' => 'nullable|boolean', 'address' => 'nullable|string|max:500',
            'customer_name' => 'nullable|string|max:190', 'customer_phone' => 'nullable|string|max:40',
            'customer_email' => 'nullable|email|max:190',
        ]);

        return $this->withProduct($request, 'pos-laundry', function (PDO $pdo, $pt = null) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-laundry');
            $stmt = $pdo->prepare('SELECT id, name, type, price FROM laundry_services WHERE id = ? AND outlet_id = ? AND active = 1');
            $stmt->execute([$data['laundry_service_id'], $outletId]);
            $svc = $stmt->fetch(PDO::FETCH_ASSOC);
            if (! $svc) {
                throw new \RuntimeException('SERVICE_NOT_FOUND');
            }
            $customerId = null;
            $phone = trim((string) ($data['customer_phone'] ?? ''));
            $email = trim((string) ($data['customer_email'] ?? ''));
            if ($phone !== '') {
                $name = trim((string) ($data['customer_name'] ?? '')) ?: 'Pelanggan';
                $find = $pdo->prepare('SELECT id, email FROM customers WHERE outlet_id = ? AND phone = ? LIMIT 1');
                $find->execute([$outletId, $phone]);
                $existing = $find->fetch(PDO::FETCH_ASSOC);
                $customerId = $existing['id'] ?? null;
                if (! $customerId) {
                    $now = gmdate('Y-m-d H:i:s');
                    $pdo->prepare('INSERT INTO customers (outlet_id, name, phone, email, address, created_at, updated_at) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$outletId, $name, $phone, $email !== '' ? $email : null, $data['address'] ?? null, $now, $now]);
                    $customerId = (int) $pdo->lastInsertId();
                } elseif ($email !== '' && empty($existing['email'])) {
                    $pdo->prepare('UPDATE customers SET email = ?, updated_at = ? WHERE id = ?')->execute([$email, gmdate('Y-m-d H:i:s'), (int) $customerId]);
                }
                $customerId = (int) $customerId;
            }
            $order = (new LaundryService($pdo))->createOrder(
                $outletId, $customerId,
                [['laundry_service_id' => (int) $svc['id'], 'name' => (string) $svc['name'], 'type' => (string) $svc['type'], 'price' => (int) $svc['price'], 'qty' => (float) $data['qty']]],
                (bool) ($data['express'] ?? false), (int) ($data['deposit'] ?? 0),
                (bool) ($data['pickup_delivery'] ?? false), $data['address'] ?? null
            );
            if ($customerId && $pt) {
                $this->notifyLaundryStatus($pdo, $order['order_id'], (string) $order['number'], 'received', $customerId, $pt);
            }

            return 'Order laundry '.$order['number'].' dibuat. Total Rp'.number_format($order['total']).'.';
        });
    }

    public function laundryTransition(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:washing,drying,ironing,packing,qc,rewash,ready,delivered,picked_up,paid,cancelled']);

        return $this->withProduct($request, 'pos-laundry', function (PDO $pdo, $pt = null) use ($order, $data) {
            $next = (new LaundryService($pdo))->transition($order, $data['status'], auth()->user()?->name);
            if (in_array($next, ['delivered', 'picked_up', 'paid'], true)) {
                app(VerticalEventPublisher::class)->laundryCompleted($pdo, $order);
            }
            $stmt = $pdo->prepare('SELECT customer_id, number FROM laundry_orders WHERE id = ?');
            $stmt->execute([$order]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && ! empty($row['customer_id']) && $pt) {
                $this->notifyLaundryStatus($pdo, $order, (string) $row['number'], $next, (int) $row['customer_id'], $pt);
            }

            return 'Order laundry #'.$order.' menjadi '.$next.'.';
        });
    }

    private function notifyLaundryStatus(PDO $pdo, int $orderId, string $number, string $status, int $customerId, ?\App\Models\Saas\ProductTenant $pt = null): void
    {
        $stmt = $pdo->prepare('SELECT phone, email FROM customers WHERE id = ?');
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        if (! $pt || (empty($customer['phone']) && empty($customer['email']))) {
            return;
        }
        $trackUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.laundry', now()->addDays(30), [
            'productTenant' => $pt->slug, 'order' => $orderId,
        ]);
        $labels = [
            'received' => 'diterima', 'washing' => 'sedang dicuci', 'drying' => 'sedang dikeringkan',
            'ironing' => 'sedang disetrika', 'packing' => 'sedang dikemas', 'qc' => 'quality check',
            'rewash' => 'dicuci ulang', 'ready' => 'siap diambil', 'delivered' => 'dalam pengiriman',
            'picked_up' => 'sudah diambil', 'paid' => 'lunas', 'cancelled' => 'dibatalkan',
        ];
        $label = $labels[$status] ?? $status;
        $body = "Halo, order laundry {$number} statusnya: {$label}.\nPantau status lengkap: {$trackUrl}";
        app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify($pt, (string) ($customer['phone'] ?? ''), 'vertical.laundry.status_changed', 'Update order laundry '.$number, $body, [
            'order_id' => $orderId, 'number' => $number, 'status' => $status, 'tracking_url' => $trackUrl,
        ], $customer['email'] ?? null);
    }

    public function laundryOrderQr(Request $request, int $order)
    {
        [$tenant, $pt, $manager] = $this->resolve($request, 'pos-laundry');
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $stmt = $pdo->prepare('SELECT id, number FROM laundry_orders WHERE id = ?');
            $stmt->execute([$order]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($row, 404);
        } finally {
            $manager->restore();
        }
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.laundry', now()->addDays(30), [
            'productTenant' => $pt->slug, 'order' => $order,
        ]);

        return $this->qrLinkView($tenant->company_name, 'Tracking Order '.$row['number'], 'Scan untuk memantau status pencucian order Anda.', $url);
    }

    public function laundryPickupStore(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'type' => 'required|in:pickup,delivery', 'courier_name' => 'nullable|string|max:120',
            'scheduled_at' => 'nullable|date', 'address' => 'nullable|string|max:500',
        ]);

        return $this->withProduct($request, 'pos-laundry', function (PDO $pdo) use ($order, $data) {
            $id = (new LaundryService($pdo))->schedulePickup($order, $data['type'], $data['courier_name'] ?? null, $data['scheduled_at'] ?? null, $data['address'] ?? null);

            return 'Jadwal '.$data['type'].' #'.$id.' disimpan.';
        });
    }

    // ── POS Apotek ───────────────────────────────────────────────────────────

    public function apotekMedicineStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => 'required|string|max:60', 'name' => 'required|string|max:190',
            'generic_name' => 'nullable|string|max:190', 'category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:30', 'price' => 'required|integer|min:0',
            'min_stock' => 'nullable|numeric|min:0', 'is_controlled' => 'nullable|boolean',
        ]);

        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-apotek');
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO medicines (outlet_id, sku, name, generic_name, category, unit, price, min_stock, is_controlled, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$outletId, $data['sku'], $data['name'], $data['generic_name'] ?? null, $data['category'] ?? null, $data['unit'] ?? 'tablet', (int) $data['price'], (float) ($data['min_stock'] ?? 0), (bool) ($data['is_controlled'] ?? false) ? 1 : 0, 1, $now, $now]);

            return 'Obat '.$data['name'].' ditambahkan.';
        });
    }

    public function apotekBatchStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'medicine_id' => 'required|integer|min:1', 'batch_number' => 'required|string|max:80',
            'expired_date' => 'required|date_format:Y-m-d', 'quantity' => 'required|numeric|min:0.001',
            'cost_price' => 'nullable|integer|min:0',
        ]);

        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM medicines WHERE id = ?');
            $chk->execute([$data['medicine_id']]);
            if ((int) $chk->fetchColumn() < 1) {
                throw new \RuntimeException('MEDICINE_NOT_FOUND');
            }
            (new ApotekService($pdo))->addBatch((int) $data['medicine_id'], $data['batch_number'], $data['expired_date'], (float) $data['quantity'], (int) ($data['cost_price'] ?? 0));

            return 'Batch '.$data['batch_number'].' disimpan.';
        });
    }

    public function apotekPrescriptionStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_name' => 'required|string|max:190', 'patient_phone' => 'nullable|string|max:40',
            'doctor_name' => 'nullable|string|max:150', 'medicine_id' => 'required|integer|min:1',
            'quantity' => 'required|numeric|min:0.01|max:10000', 'dosage' => 'nullable|string|max:120',
            'medicine_id_2' => 'nullable|integer|min:1|different:medicine_id',
            'quantity_2' => 'nullable|numeric|min:0.01|max:10000', 'dosage_2' => 'nullable|string|max:120',
        ]);

        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-apotek');
            $wanted = [[$data['medicine_id'], $data['quantity'], $data['dosage'] ?? null]];
            if (! empty($data['medicine_id_2']) && ! empty($data['quantity_2'])) {
                $wanted[] = [$data['medicine_id_2'], $data['quantity_2'], $data['dosage_2'] ?? null];
            }
            $items = [];
            foreach ($wanted as [$medId, $qty, $dosage]) {
                $stmt = $pdo->prepare('SELECT id, name, price FROM medicines WHERE id = ? AND outlet_id = ? AND active = 1');
                $stmt->execute([$medId, $outletId]);
                $med = $stmt->fetch(PDO::FETCH_ASSOC);
                if (! $med) {
                    throw new \RuntimeException('MEDICINE_NOT_FOUND');
                }
                $items[] = [
                    'medicine_id' => (int) $med['id'], 'medicine_name' => (string) $med['name'],
                    'dosage' => $dosage, 'quantity' => (float) $qty, 'unit_price' => (int) $med['price'],
                ];
            }
            $rx = (new ApotekService($pdo))->createPrescription(
                $outletId, $data['patient_name'], $data['doctor_name'] ?? null, $items, $data['patient_phone'] ?? null
            );
            $message = 'Resep '.$rx['number'].' dibuat. Total Rp'.number_format($rx['total']).'.';
            if (! empty($rx['interaction_warnings'])) {
                $message .= ' Peringatan interaksi: '.$this->formatInteractionWarnings($rx['interaction_warnings']);
            }

            return $message;
        });
    }

    public function apotekValidate(Request $request, int $prescription): RedirectResponse
    {
        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($prescription) {
            $user = auth()->user();
            $svc = new ApotekService($pdo);
            $next = $svc->validatePrescription($prescription, (string) ($user?->role ?? ''), (string) ($user?->name ?? 'user'));
            $message = 'Resep #'.$prescription.' tervalidasi ('.$next.').';
            $warnings = $svc->prescriptionWarnings($prescription);
            if ($warnings !== []) {
                $message .= ' Peringatan interaksi: '.$this->formatInteractionWarnings($warnings);
            }

            return $message;
        });
    }

    public function apotekInteractionStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'medicine_a_id' => 'required|integer|min:1',
            'medicine_b_id' => 'required|integer|min:1|different:medicine_a_id',
            'severity' => 'required|in:minor,moderate,major',
            'note' => 'nullable|string|max:255',
        ]);

        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($data) {
            $outletId = $this->outletId($pdo, 'pos-apotek');
            (new ApotekService($pdo))->addInteraction($outletId, (int) $data['medicine_a_id'], (int) $data['medicine_b_id'], $data['severity'], $data['note'] ?? null);

            return 'Interaksi obat disimpan.';
        });
    }

    public function apotekInteractionDestroy(Request $request, int $interaction): RedirectResponse
    {
        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($interaction) {
            (new ApotekService($pdo))->deleteInteraction($interaction);

            return 'Interaksi obat dihapus.';
        });
    }

    public function apotekBatchRecall(Request $request, int $batch): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);

        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo, $pt = null) use ($batch, $data, $request) {
            (new ApotekService($pdo))->recallBatch($batch, $data['reason']);
            if ($pt) {
                \App\Models\Saas\SaasAuditLog::create([
                    'tenant_id' => $pt->tenant_id,
                    'action' => 'apotek.batch_recalled',
                    'detail' => 'Batch obat #'.$batch.' di-recall: '.$data['reason'],
                    'ip' => $request->ip(),
                ]);
            }

            return 'Batch #'.$batch.' ditandai recall dan tidak akan dipakai FEFO.';
        });
    }

    public function apotekBatchUnrecall(Request $request, int $batch): RedirectResponse
    {
        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo, $pt = null) use ($batch, $request) {
            (new ApotekService($pdo))->unrecallBatch($batch);
            if ($pt) {
                \App\Models\Saas\SaasAuditLog::create([
                    'tenant_id' => $pt->tenant_id,
                    'action' => 'apotek.batch_unrecalled',
                    'detail' => 'Recall batch obat #'.$batch.' dipulihkan.',
                    'ip' => $request->ip(),
                ]);
            }

            return 'Batch #'.$batch.' dipulihkan dari recall.';
        });
    }

    /** @param array<int,array<string,mixed>> $warnings */
    private function formatInteractionWarnings(array $warnings): string
    {
        return implode('; ', array_map(
            fn ($w) => $w['medicine_a'].' + '.$w['medicine_b'].' ('.strtoupper((string) $w['severity']).')'.($w['note'] ? ' - '.$w['note'] : ''),
            $warnings
        ));
    }

    public function apotekDispense(Request $request, int $prescription): RedirectResponse
    {
        return $this->withProduct($request, 'pos-apotek', function (PDO $pdo) use ($prescription) {
            $user = auth()->user();
            $res = (new ApotekService($pdo))->dispense($prescription, (string) ($user?->role ?? ''), (string) ($user?->name ?? 'user'), gmdate('Y-m-d'));
            app(VerticalEventPublisher::class)->apotekDispensed($pdo, $prescription);

            return 'Resep #'.$prescription.' diserahkan ('.$res['status'].', '.count($res['allocations']).' batch FEFO).';
        });
    }

    // ── Infrastruktur ────────────────────────────────────────────────────────

    /** @return array{0:Tenant,1:ProductTenant,2:ProductTenantDatabaseManager} */
    private function resolve(Request $request, string $product): array
    {
        $tenant = TenantContext::get() ?? $request->attributes->get('tenant');
        if (! $tenant instanceof Tenant) {
            abort(403, 'Konteks tenant diperlukan.');
        }
        $user = auth()->user();
        if ($user && method_exists($user, 'canAccessProduct') && ! $user->canAccessProduct($product)) {
            abort(403, 'Akun Anda tidak memiliki akses ke aplikasi '.self::LABELS[$product].'.');
        }
        if (! app(EntitlementService::class)->hasProduct($tenant, $product)) {
            abort(403, 'Produk '.self::LABELS[$product].' belum aktif/berlangganan untuk tenant ini.');
        }
        $model = Product::where('slug', $product)->first();
        $pt = $model ? ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $model->getKey())->first() : null;
        if (! $pt || $pt->status !== 'active') {
            abort(409, 'Database produk '.self::LABELS[$product].' belum aktif (jalankan provisioning dari Workspace).');
        }

        return [$tenant, $pt, app(ProductTenantDatabaseManager::class)];
    }

    private function withProduct(Request $request, string $product, callable $fn): RedirectResponse
    {
        try {
            [, $pt, $manager] = $this->resolve($request, $product);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if ($e->getStatusCode() === 403 && str_contains($e->getMessage(), 'tidak memiliki akses ke aplikasi')) {
                throw $e;
            }
            return redirect()->route('workspace.vertical.show', $product)->withErrors(['vertical' => $e->getMessage()]);
        }
        $manager->use($pt);
        try {
            $pdo = DB::connection('product_tenant')->getPdo();
            $message = $fn($pdo, $pt, $request);

            return redirect()->route('workspace.vertical.show', $product)->with('success', (string) $message);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\PDOException $e) {
            return redirect()->route('workspace.vertical.show', $product)->withErrors(['vertical' => 'Operasi ditolak database (kemungkinan data duplikat/tidak valid).'])->withInput();
        } catch (\RuntimeException $e) {
            return redirect()->route('workspace.vertical.show', $product)->withErrors(['vertical' => 'Gagal: '.$e->getMessage()])->withInput();
        } finally {
            $manager->restore();
        }
    }

    /** @return array<string,mixed> */
    private function pageData(PDO $pdo, string $product, int $outletId): array
    {
        $all = fn (string $sql) => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($product === 'pos-resto') {
            return [
                'tables' => $all('SELECT * FROM resto_tables WHERE outlet_id = '.$outletId.' ORDER BY area ASC, code ASC'),
                'menu' => $all('SELECT mi.*, mc.name AS category_name FROM menu_items mi LEFT JOIN menu_categories mc ON mc.id = mi.menu_category_id WHERE mi.outlet_id = '.$outletId.' ORDER BY mi.id DESC LIMIT 100'),
                'orders' => $all('SELECT * FROM resto_orders WHERE outlet_id = '.$outletId.' ORDER BY id DESC LIMIT 20'),
                'tickets' => $all('SELECT kt.*, ro.number AS order_number FROM kitchen_tickets kt JOIN resto_orders ro ON ro.id = kt.resto_order_id ORDER BY kt.id DESC LIMIT 20'),
                'reservations' => $all('SELECT r.*, rt.code AS table_code, rt.name AS table_name FROM reservations r LEFT JOIN resto_tables rt ON rt.id = r.resto_table_id WHERE r.outlet_id = '.$outletId.' ORDER BY r.reserved_at DESC LIMIT 30'),
            ];
        }
        if ($product === 'pos-bengkel') {
            $bookings = [];
            try {
                $bookings = $all('SELECT * FROM service_bookings ORDER BY id DESC LIMIT 30');
            } catch (\Throwable) {
                $bookings = [];
            }

            return [
                'workOrders' => $all('SELECT wo.*, c.name AS customer_name, c.phone, v.plate_number, v.brand FROM work_orders wo JOIN customers c ON c.id = wo.customer_id JOIN vehicles v ON v.id = wo.vehicle_id ORDER BY wo.id DESC LIMIT 20'),
                'bookings' => $bookings,
            ];
        }
        if ($product === 'pos-laundry') {
            return [
                'services' => $all('SELECT * FROM laundry_services WHERE outlet_id = '.$outletId.' ORDER BY id DESC LIMIT 100'),
                'orders' => $all('SELECT * FROM laundry_orders WHERE outlet_id = '.$outletId.' ORDER BY id DESC LIMIT 20'),
                'pickups' => $all('SELECT p.*, o.number AS order_number FROM laundry_pickups p JOIN laundry_orders o ON o.id = p.laundry_order_id ORDER BY p.id DESC LIMIT 20'),
            ];
        }

        $interactions = [];
        try {
            $interactions = $all('SELECT di.*, ma.name AS medicine_a, mb.name AS medicine_b FROM drug_interactions di JOIN medicines ma ON ma.id = di.medicine_a_id JOIN medicines mb ON mb.id = di.medicine_b_id WHERE di.outlet_id = '.$outletId.' ORDER BY di.severity DESC, di.id DESC LIMIT 100');
        } catch (\Throwable) {
            $interactions = [];
        }

        return [
            'medicines' => $all('SELECT * FROM medicines WHERE outlet_id = '.$outletId.' ORDER BY id DESC LIMIT 100'),
            'batches' => $all('SELECT b.*, m.name AS medicine_name, m.sku FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id WHERE m.outlet_id = '.$outletId.' ORDER BY b.expired_date ASC, b.id ASC LIMIT 100'),
            'prescriptions' => $all('SELECT * FROM prescriptions WHERE outlet_id = '.$outletId.' ORDER BY id DESC LIMIT 20'),
            'expiring' => (new ApotekService($pdo))->expiringSoon($outletId, gmdate('Y-m-d'), 30),
            'interactions' => $interactions,
        ];
    }

    private function outletId(PDO $pdo, string $product): int
    {
        $table = $product === 'pos-bengkel' ? 'branches' : 'outlets';
        $id = (int) $pdo->query('SELECT id FROM '.$table.' WHERE active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($id < 1) {
            throw new \RuntimeException('OUTLET_NOT_FOUND');
        }

        return $id;
    }
}
