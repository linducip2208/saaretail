<?php

namespace App\Http\Controllers;

use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\ProductTenantDatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;
use SaasCore\PosCore\Vertical\BengkelService;
use SaasCore\PosCore\Vertical\RestoService;

/**
 * Tautan publik bertanda tangan (signed URL) untuk pelanggan:
 * - RestO: QR / link self-order di meja.
 * - Bengkel: link persetujuan estimasi work order.
 * - Laundry: link tracking status order.
 *
 * Tidak membutuhkan login; akses hanya lewat URL bertanda tangan yang dibuat
 * dari panel tenant, dan tetap membaca database Product Tenant terisolasi.
 */
class VerticalPublicController extends Controller
{
    private function resolveProductTenant(string $slug, string $productSlug): array
    {
        $pt = ProductTenant::with(['product', 'tenant'])->where('slug', $slug)->where('status', 'active')->firstOrFail();
        abort_unless($pt->product && $pt->product->slug === $productSlug, 404);

        $tenant = $pt->tenant;
        abort_unless($tenant instanceof Tenant && $tenant->status === 'active', 404);
        try {
            abort_unless(app(EntitlementService::class)->hasProduct($tenant, $productSlug), 404);
        } catch (\Throwable) {
            abort(404);
        }

        return [$pt, $tenant];
    }

    /** @param callable(PDO):mixed $fn */
    private function withPdo(ProductTenant $pt, callable $fn): mixed
    {
        $manager = app(ProductTenantDatabaseManager::class);
        $manager->use($pt);
        try {
            return $fn(DB::connection('product_tenant')->getPdo());
        } finally {
            $manager->restore();
        }
    }

    private function outletId(PDO $pdo, string $table = 'outlets'): int
    {
        $id = (int) $pdo->query('SELECT id FROM '.$table.' WHERE active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
        abort_if($id < 1, 404);

        return $id;
    }

    // ── RestO self-order ────────────────────────────────────────────────────

    public function restoMenu(string $productTenant, int $table)
    {
        [$pt, $tenant] = $this->resolveProductTenant($productTenant, 'pos-resto');
        $data = $this->withPdo($pt, function (PDO $pdo) use ($table) {
            $outletId = $this->outletId($pdo);
            $stmt = $pdo->prepare('SELECT * FROM resto_tables WHERE id = ? AND outlet_id = ? AND active = 1');
            $stmt->execute([$table, $outletId]);
            $tableRow = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($tableRow, 404);
            $stmt = $pdo->prepare('SELECT mi.*, mc.name AS category_name FROM menu_items mi LEFT JOIN menu_categories mc ON mc.id = mi.menu_category_id WHERE mi.outlet_id = ? AND mi.available = 1 ORDER BY mc.name ASC, mi.name ASC');
            $stmt->execute([$outletId]);

            return ['table' => $tableRow, 'menu' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'outletId' => $outletId];
        });

        return view('vertical-public.resto-menu', [
            'tenantName' => $tenant->company_name,
            'table' => $data['table'],
            'menu' => $data['menu'],
            'actionUrl' => request()->fullUrl(),
        ]);
    }

    public function restoOrder(Request $request, string $productTenant, int $table)
    {
        [$pt] = $this->resolveProductTenant($productTenant, 'pos-resto');
        $data = $request->validate([
            'guests' => 'nullable|integer|min:1|max:50',
            'qty' => 'required|array',
            'qty.*' => 'nullable|integer|min:0|max:99',
        ]);

        $result = $this->withPdo($pt, function (PDO $pdo) use ($table, $data) {
            $outletId = $this->outletId($pdo);
            $stmt = $pdo->prepare('SELECT * FROM resto_tables WHERE id = ? AND outlet_id = ? AND active = 1');
            $stmt->execute([$table, $outletId]);
            abort_unless($stmt->fetch(PDO::FETCH_ASSOC), 404);

            $requested = collect($data['qty'])->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0);
            if ($requested->isEmpty()) {
                throw ValidationException::withMessages(['qty' => 'Pilih minimal satu menu dengan jumlah lebih dari 0.']);
            }
            $placeholders = implode(',', array_fill(0, $requested->count(), '?'));
            $menuStmt = $pdo->prepare("SELECT id, name, price, station FROM menu_items WHERE outlet_id = ? AND available = 1 AND id IN ({$placeholders})");
            $menuStmt->execute(array_merge([$outletId], $requested->keys()->map(fn ($v) => (int) $v)->all()));
            $items = [];
            foreach ($menuStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $qty = (int) $requested->get($row['id'], 0);
                if ($qty > 0) {
                    $items[] = [
                        'menu_item_id' => (int) $row['id'], 'name' => (string) $row['name'],
                        'quantity' => $qty, 'unit_price' => (int) $row['price'], 'station' => $row['station'] ?? null,
                        'notes' => 'Self-order meja '.$table,
                    ];
                }
            }
            if ($items === []) {
                throw ValidationException::withMessages(['qty' => 'Menu yang dipilih tidak tersedia.']);
            }
            $order = (new RestoService($pdo))->openOrder(
                $outletId, $table, $items, (int) ($data['guests'] ?? 1)
            );

            return $order;
        });

        return redirect()->to(request()->fullUrl())
            ->with('success', 'Pesanan '.$result['number'].' dibuat. Total Rp'.number_format((int) $result['total']).'. Mohon tunggu di meja.');
    }

    // ── RestO reservation ───────────────────────────────────────────────────

    public function restoReservationForm(string $productTenant)
    {
        [$pt, $tenant] = $this->resolveProductTenant($productTenant, 'pos-resto');
        $tables = $this->withPdo($pt, function (PDO $pdo) {
            $outletId = $this->outletId($pdo);

            return $pdo->query('SELECT id, code, name, area, capacity, status FROM resto_tables WHERE outlet_id = '.$outletId.' AND active = 1 ORDER BY area ASC, code ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        });

        return view('vertical-public.resto-reservation', [
            'tenantName' => $tenant->company_name,
            'tables' => $tables,
            'actionUrl' => request()->fullUrl(),
        ] + $this->pushViewData($pt));
    }

    public function restoReservationStore(Request $request, string $productTenant)
    {
        [$pt] = $this->resolveProductTenant($productTenant, 'pos-resto');
        $data = $request->validate([
            'customer_name' => 'required|string|max:190',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:190',
            'table_id' => 'nullable|integer|min:1',
            'party_size' => 'required|integer|min:1|max:50',
            'reserved_date' => 'required|date_format:Y-m-d',
            'reserved_time' => ['required', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $reservation = $this->withPdo($pt, function (PDO $pdo) use ($data) {
                $outletId = $this->outletId($pdo);
                $tableId = ! empty($data['table_id']) ? (int) $data['table_id'] : null;

                return (new RestoService($pdo))->createReservation(
                    $outletId, $tableId, $data['customer_name'], $data['phone'] ?? null,
                    (int) $data['party_size'], $data['reserved_date'].' '.$data['reserved_time'].':00', $data['notes'] ?? null,
                    $data['email'] ?? null
                );
            });
        } catch (\RuntimeException $e) {
            $message = match ($e->getMessage()) {
                'TABLE_ALREADY_RESERVED' => 'Meja yang dipilih sudah direservasi pada jam tersebut (selisih ±2 jam). Pilih meja atau jam lain.',
                'TABLE_CAPACITY_EXCEEDED' => 'Jumlah tamu melebihi kapasitas meja yang dipilih.',
                'TABLE_NOT_FOUND' => 'Meja yang dipilih tidak tersedia.',
                default => 'Reservasi tidak dapat dibuat: '.$e->getMessage(),
            };
            throw ValidationException::withMessages(['table_id' => $message]);
        }
        app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
            $pt, $data['phone'] ?? null, 'vertical.resto.reservation_created',
            'Reservasi meja diterima',
            'Halo '.$data['customer_name'].', reservasi meja untuk '.$data['party_size'].' orang pada '.$data['reserved_date'].' pukul '.$data['reserved_time'].' sudah kami terima. Mohon datang tepat waktu.',
            ['reservation_id' => $reservation['reservation_id'], 'reserved_at' => $reservation['reserved_at']],
            $data['email'] ?? null
        );

        return redirect()->to(request()->fullUrl())
            ->with('success', 'Reservasi berhasil dikirim. Kami menunggu kedatangan Anda pada '.$data['reserved_date'].' pukul '.$data['reserved_time'].'.');
    }

    // ── Bengkel approval ────────────────────────────────────────────────────

    public function bengkelBookingForm(string $productTenant)
    {
        [$pt, $tenant] = $this->resolveProductTenant($productTenant, 'pos-bengkel');

        return view('vertical-public.bengkel-booking', [
            'tenantName' => $tenant->company_name,
            'actionUrl' => request()->fullUrl(),
        ] + $this->pushViewData($pt));
    }

    public function bengkelBookingStore(Request $request, string $productTenant)
    {
        [$pt] = $this->resolveProductTenant($productTenant, 'pos-bengkel');
        $data = $request->validate([
            'customer_name' => 'required|string|max:190',
            'phone' => 'required|string|max:40',
            'email' => 'nullable|email|max:190',
            'plate_number' => 'required|string|max:30',
            'brand' => 'nullable|string|max:80',
            'complaint' => 'nullable|string|max:1000',
            'preferred_date' => 'nullable|date_format:Y-m-d',
            'preferred_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
        ]);

        $booking = $this->withPdo($pt, function (PDO $pdo) use ($data) {
            $branchId = $this->outletId($pdo, 'branches');

            return (new BengkelService($pdo))->createBooking(
                $branchId, $data['customer_name'], $data['phone'], $data['plate_number'],
                $data['brand'] ?? null, $data['complaint'] ?? null,
                $data['preferred_date'] ?? null, $data['preferred_time'] ?? null,
                $data['email'] ?? null
            );
        });
        app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
            $pt, $data['phone'], 'vertical.bengkel.booking_created',
            'Booking servis diterima',
            'Booking servis '.$booking['number'].' untuk kendaraan '.strtoupper($data['plate_number']).' sudah kami terima. Kami akan menghubungi Anda untuk konfirmasi jadwal.',
            ['booking_id' => $booking['booking_id'], 'number' => $booking['number']],
            $data['email'] ?? null
        );

        return redirect()->to(request()->fullUrl())
            ->with('success', 'Booking '.$booking['number'].' berhasil dikirim. Tim bengkel akan menghubungi Anda.')
            ->with('booking_number', $booking['number']);
    }

    public function bengkelApproval(string $productTenant, int $workOrder)
    {
        [$pt, $tenant] = $this->resolveProductTenant($productTenant, 'pos-bengkel');
        $data = $this->withPdo($pt, function (PDO $pdo) use ($workOrder) {
            $stmt = $pdo->prepare('SELECT wo.*, c.name AS customer_name, c.phone, v.plate_number, v.brand FROM work_orders wo JOIN customers c ON c.id = wo.customer_id JOIN vehicles v ON v.id = wo.vehicle_id WHERE wo.id = ?');
            $stmt->execute([$workOrder]);
            $wo = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($wo, 404);
            $items = $pdo->prepare('SELECT * FROM work_order_items WHERE work_order_id = ? ORDER BY id ASC');
            $items->execute([$workOrder]);

            return ['workOrder' => $wo, 'items' => $items->fetchAll(PDO::FETCH_ASSOC) ?: []];
        });

        return view('vertical-public.bengkel-approval', [
            'tenantName' => $tenant->company_name,
            'wo' => $data['workOrder'],
            'items' => $data['items'],
            'actionUrl' => request()->fullUrl(),
        ]);
    }

    public function bengkelApprovalRespond(Request $request, string $productTenant, int $workOrder)
    {
        [$pt] = $this->resolveProductTenant($productTenant, 'pos-bengkel');
        $data = $request->validate(['decision' => 'required|in:approve,reject']);

        $this->withPdo($pt, function (PDO $pdo) use ($workOrder, $data, $pt) {
            $stmt = $pdo->prepare('SELECT wo.status, wo.number, c.phone, c.email FROM work_orders wo JOIN customers c ON c.id = wo.customer_id WHERE wo.id = ?');
            $stmt->execute([$workOrder]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($row, 404);
            if ($row['status'] !== 'estimated') {
                throw ValidationException::withMessages(['decision' => 'Estimasi ini tidak dalam status menunggu persetujuan (status: '.$row['status'].').']);
            }
            $next = $data['decision'] === 'approve' ? 'approved' : 'rejected';
            (new BengkelService($pdo))->transition($workOrder, $next, 'Pelanggan via link');
            app(\App\Services\Saas\VerticalCustomerNotifier::class)->notify(
                $pt,
                (string) ($row['phone'] ?? ''),
                'vertical.bengkel.status_changed',
                'Konfirmasi servis '.$row['number'],
                $data['decision'] === 'approve'
                    ? 'Terima kasih, estimasi servis '.$row['number'].' telah Anda setujui. Mekanik akan segera mengerjakan kendaraan Anda.'
                    : 'Estimasi servis '.$row['number'].' telah Anda tolak. Silakan hubungi bengkel untuk informasi lanjutan.',
                ['work_order_id' => $workOrder, 'number' => $row['number'], 'status' => $next],
                $row['email'] ?? null
            );
        });

        return redirect()->to(request()->fullUrl())
            ->with('success', $data['decision'] === 'approve' ? 'Estimasi disetujui. Terima kasih.' : 'Estimasi ditolak.');
    }

    // ── Laundry tracking ────────────────────────────────────────────────────

    public function laundryTrack(string $productTenant, int $order)
    {
        [$pt, $tenant] = $this->resolveProductTenant($productTenant, 'pos-laundry');
        $data = $this->withPdo($pt, function (PDO $pdo) use ($order) {
            $stmt = $pdo->prepare('SELECT * FROM laundry_orders WHERE id = ?');
            $stmt->execute([$order]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            abort_unless($row, 404);
            $items = $pdo->prepare('SELECT * FROM laundry_order_items WHERE laundry_order_id = ? ORDER BY id ASC');
            $items->execute([$order]);
            $histories = $pdo->prepare('SELECT * FROM laundry_status_histories WHERE laundry_order_id = ? ORDER BY id ASC');
            $histories->execute([$order]);

            return [
                'order' => $row,
                'items' => $items->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'histories' => $histories->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ];
        });

        return view('vertical-public.laundry-track', [
            'tenantName' => $tenant->company_name,
            'order' => $data['order'],
            'items' => $data['items'],
            'histories' => $data['histories'],
        ]);
    }

    /** @return array{pushPublicKey:?string,pushTokenUrl:?string} */
    private function pushViewData(ProductTenant $pt): array
    {
        $webPush = app(\App\Services\Saas\WebPushService::class);
        if (! $webPush->enabled()) {
            return ['pushPublicKey' => null, 'pushTokenUrl' => null];
        }

        return [
            'pushPublicKey' => $webPush->publicKey(),
            'pushTokenUrl' => \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'vertical.public.push-token', now()->addDays(7), ['productTenant' => $pt->slug]
            ),
        ];
    }

    // ── Push device token pelanggan ─────────────────────────────────────────

    /**
     * Registrasi token push perangkat pelanggan lewat signed URL (tanpa login).
     * Token dipakai VerticalCustomerNotifier saat mengirim notifikasi channel push.
     */
    public function pushTokenRegister(Request $request, string $productTenant)
    {
        $pt = ProductTenant::with(['product', 'tenant'])->where('slug', $productTenant)->where('status', 'active')->firstOrFail();
        $tenant = $pt->tenant;
        abort_unless($tenant instanceof Tenant && $tenant->status === 'active', 404);
        abort_unless($pt->product, 404);
        try {
            abort_unless(app(EntitlementService::class)->hasProduct($tenant, $pt->product->slug), 404);
        } catch (\Throwable) {
            abort(404);
        }
        $data = $request->validate([
            'token' => 'required|string|max:500',
            'p256dh' => 'nullable|string|max:255',
            'auth' => 'nullable|string|max:255',
            'platform' => 'nullable|in:web,android,ios',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:40',
        ]);
        $contact = trim((string) ($data['email'] ?? ''));
        if ($contact === '') {
            $contact = trim((string) ($data['phone'] ?? ''));
        }
        if ($contact === '') {
            $message = 'Email atau nomor telepon pelanggan wajib diisi.';

            return response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 422);
        }
        try {
            $record = app(\App\Services\Saas\PushTokenService::class)->register(
                $tenant, $pt->product->slug, $contact, $data['token'], $data['platform'] ?? 'web',
                $data['p256dh'] ?? null, $data['auth'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['token' => [$e->getMessage()]]], 422);
        }

        return response()->json([
            'ok' => true,
            'contact_type' => $record->contact_type,
            'platform' => $record->platform,
        ]);
    }
}
