<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;

/**
 * UI operasional vertikal di panel tenant (/app/workspace/vertical/{product}).
 */
class VerticalWorkspaceUiTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
    }

    private function provisionAndLogin(string $product, string $slug, string $email, string $role = 'owner'): Tenant
    {
        $this->post('/daftar', [
            'company_name' => 'PT UI '.$product, 'slug' => $slug,
            'owner_name' => 'Owner UI', 'owner_email' => $email,
            'password' => 'rahasia12345', 'plan_slug' => 'starter',
            'product_slug' => $product, 'billing_cycle' => 'monthly',
        ])->assertOk();
        GlobalUser::where('email', $email)->firstOrFail()->update([
            'email_verified_at' => now(), 'password' => 'password', 'active' => true,
        ]);
        $tenant = Tenant::where('slug', $slug)->firstOrFail();

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant);
        try {
            DB::connection('tenant')->table('users')->where('email', $email)->update([
                'password' => bcrypt('password'), 'role' => $role,
            ]);
        } finally {
            $db->restoreCentral();
        }
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');

        return $tenant->fresh();
    }

    /** @param callable(\PDO):mixed $fn */
    private function withProductPdo(Tenant $tenant, string $product, callable $fn): mixed
    {
        $model = Product::where('slug', $product)->firstOrFail();
        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $model->getKey())->firstOrFail();
        $manager = app(ProductTenantDatabaseManager::class);
        $manager->use($pt);
        try {
            return $fn(DB::connection('product_tenant')->getPdo());
        } finally {
            $manager->restore();
        }
    }

    public function test_workspace_vertical_resto_ui_order_kitchen_and_payment_flow(): void
    {
        $tenant = $this->provisionAndLogin('pos-resto', 'ui_resto', 'ui_resto@vertical.test');

        $this->get('/app/workspace')->assertOk()
            ->assertSee('Buka Operasional', false)
            ->assertSee(route('workspace.vertical.show', 'pos-resto'), false);

        $this->get('/app/workspace/vertical/pos-resto')->assertOk()
            ->assertSee('POS RestO', false)
            ->assertSee('Tambah Meja', false)
            ->assertSee('Buat Order', false)
            ->assertSee('Kitchen Display', false);

        $this->post(route('workspace.vertical.resto.table.store'), ['code' => 'M01', 'name' => 'Meja 01', 'area' => 'Indoor', 'capacity' => 4])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');
        $this->post(route('workspace.vertical.resto.menu.store'), ['name' => 'Nasi Goreng', 'price' => 25000, 'station' => 'grill', 'category_name' => 'Makanan'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');

        $ids = $this->withProductPdo($tenant, 'pos-resto', function (\PDO $pdo) {
            return [
                'table' => (int) $pdo->query('SELECT id FROM resto_tables LIMIT 1')->fetchColumn(),
                'menu' => (int) $pdo->query('SELECT id FROM menu_items LIMIT 1')->fetchColumn(),
            ];
        });

        $this->get('/app/workspace/vertical/pos-resto')->assertOk()
            ->assertSee('M01', false)->assertSee('Nasi Goreng', false);

        $this->post(route('workspace.vertical.resto.order.store'), [
            'table_id' => $ids['table'], 'menu_item_id' => $ids['menu'], 'quantity' => 2, 'guests' => 2,
        ])->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');

        $order = $this->withProductPdo($tenant, 'pos-resto', function (\PDO $pdo) {
            $order = $pdo->query('SELECT * FROM resto_orders ORDER BY id DESC LIMIT 1')->fetch(\PDO::FETCH_ASSOC);
            $ticket = (int) $pdo->query('SELECT id FROM kitchen_tickets ORDER BY id DESC LIMIT 1')->fetchColumn();
            $table = (string) $pdo->query('SELECT status FROM resto_tables LIMIT 1')->fetchColumn();

            return compact('order', 'ticket', 'table');
        });
        $this->assertSame('open', $order['order']['status']);
        $this->assertSame(57750, (int) $order['order']['total']); // 50.000 + service 2.500 + tax 5.250
        $this->assertSame('occupied', $order['table']);

        $this->post(route('workspace.vertical.resto.kitchen.transition', $order['ticket']), ['status' => 'firing'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');
        foreach (['confirmed', 'preparing', 'ready', 'served'] as $status) {
            $this->post(route('workspace.vertical.resto.order.transition', $order['order']['id']), ['status' => $status])
                ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');
        }
        // Pembayaran kurang ditolak, pembayaran cukup melunasi + meja kembali available.
        $this->post(route('workspace.vertical.resto.order.pay', $order['order']['id']), ['paid_amount' => 50000])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHasErrors('vertical');
        $this->post(route('workspace.vertical.resto.order.pay', $order['order']['id']), ['paid_amount' => 60000])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');

        $final = $this->withProductPdo($tenant, 'pos-resto', function (\PDO $pdo) {
            return [
                'order' => $pdo->query('SELECT * FROM resto_orders ORDER BY id DESC LIMIT 1')->fetch(\PDO::FETCH_ASSOC),
                'table' => (string) $pdo->query('SELECT status FROM resto_tables LIMIT 1')->fetchColumn(),
            ];
        });
        $this->assertSame('paid', $final['order']['status']);
        $this->assertSame(60000, (int) $final['order']['paid_total']);
        $this->assertSame('available', $final['table']);
        $this->assertTrue(\App\Models\Saas\EventInbox::where('company_tenant_id', $tenant->getKey())
            ->where('event_type', 'resto.order.completed')->exists(), 'UI pay harus mengirim event resto.order.completed');
        $this->get('/app/workspace/vertical/pos-resto')->assertOk()->assertSee('paid', false);
    }

    public function test_workspace_vertical_bengkel_ui_work_order_add_item_and_transition(): void
    {
        $tenant = $this->provisionAndLogin('pos-bengkel', 'ui_bengkel', 'ui_bengkel@vertical.test');
        $this->get('/app/workspace/vertical/pos-bengkel')->assertOk()
            ->assertSee('POS Bengkel', false)->assertSee('Work Order Baru', false);

        $this->post(route('workspace.vertical.bengkel.work-order.store'), [
            'customer_name' => 'Budi', 'phone' => '08123456789', 'plate_number' => 'B 1234 XYZ', 'brand' => 'Toyota',
            'labor_name' => 'Jasa servis', 'labor_price' => 150000,
            'part_name' => 'Oli', 'part_price' => 75000, 'part_qty' => 2,
        ])->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHas('success');

        $woId = $this->withProductPdo($tenant, 'pos-bengkel', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM work_orders LIMIT 1')->fetchColumn());
        $this->get('/app/workspace/vertical/pos-bengkel')->assertOk()->assertSee('Budi', false)->assertSee('B 1234 XYZ', false);

        $this->post(route('workspace.vertical.bengkel.work-order.item', $woId), [
            'type' => 'labor', 'name' => 'Servis AC', 'qty' => 1, 'unit_price' => 50000,
        ])->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHas('success');
        $total = $this->withProductPdo($tenant, 'pos-bengkel', function (\PDO $pdo) {
            return [
                'total' => (int) $pdo->query('SELECT estimated_total FROM work_orders LIMIT 1')->fetchColumn(),
                'items' => (int) $pdo->query('SELECT COUNT(*) FROM work_order_items')->fetchColumn(),
            ];
        });
        $this->assertSame(388500, $total['total']);
        $this->assertSame(3, $total['items']);

        foreach (['estimated', 'approved', 'in_progress', 'qc', 'completed'] as $status) {
            $this->post(route('workspace.vertical.bengkel.work-order.transition', $woId), ['status' => $status])
                ->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHas('success');
        }
        $this->post(route('workspace.vertical.bengkel.work-order.transition', $woId), ['status' => 'paid'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHasErrors('vertical');
        $this->assertSame('completed', $this->withProductPdo($tenant, 'pos-bengkel', fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM work_orders LIMIT 1')->fetchColumn()));
    }

    public function test_workspace_vertical_laundry_ui_service_order_and_pickup(): void
    {
        $tenant = $this->provisionAndLogin('pos-laundry', 'ui_laundry', 'ui_laundry@vertical.test');
        $this->get('/app/workspace/vertical/pos-laundry')->assertOk()
            ->assertSee('POS Laundry', false)->assertSee('Order Laundry Baru', false);

        $this->post(route('workspace.vertical.laundry.service.store'), [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'estimated_hours' => 24,
        ])->assertRedirect(route('workspace.vertical.show', 'pos-laundry'))->assertSessionHas('success');
        $serviceId = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_services LIMIT 1')->fetchColumn());

        $this->post(route('workspace.vertical.laundry.order.store'), [
            'laundry_service_id' => $serviceId, 'qty' => 3.5, 'deposit' => 20000,
            'express' => 1, 'pickup_delivery' => 1, 'address' => 'Jl. Merdeka 1',
        ])->assertRedirect(route('workspace.vertical.show', 'pos-laundry'))->assertSessionHas('success');
        $order = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => $pdo->query('SELECT * FROM laundry_orders LIMIT 1')->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame(36750, (int) $order['total']); // 24.500 + express 50% 12.250
        $this->assertSame(16750, (int) $order['remaining']);

        $this->post(route('workspace.vertical.laundry.order.pickup', $order['id']), [
            'type' => 'delivery', 'courier_name' => 'Kurir Andi', 'scheduled_at' => '2026-12-20 10:00:00', 'address' => 'Jl. Merdeka 1',
        ])->assertRedirect(route('workspace.vertical.show', 'pos-laundry'))->assertSessionHas('success');
        foreach (['washing', 'drying', 'ironing', 'packing', 'qc', 'ready', 'delivered', 'paid'] as $status) {
            $this->post(route('workspace.vertical.laundry.order.transition', $order['id']), ['status' => $status])
                ->assertRedirect(route('workspace.vertical.show', 'pos-laundry'))->assertSessionHas('success');
        }
        $this->assertSame(0, (int) $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT remaining FROM laundry_orders LIMIT 1')->fetchColumn()));
        $this->get('/app/workspace/vertical/pos-laundry')->assertOk()->assertSee('Kurir Andi', false);
    }

    public function test_bengkel_public_online_booking_then_confirm_and_convert_to_work_order(): void
    {
        $tenant = $this->provisionAndLogin('pos-bengkel', 'ui_bengkel_book', 'ui_bengkel_book@vertical.test');
        $model = Product::where('slug', 'pos-bengkel')->firstOrFail();
        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $model->getKey())->firstOrFail();

        $this->get('/app/workspace/vertical/pos-bengkel')->assertOk()->assertSee('Link Booking Online', false);
        $bookingUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel.booking', now()->addDay(), [
            'productTenant' => $pt->slug,
        ]);
        $this->get(route('vertical.public.bengkel.booking', ['productTenant' => $pt->slug]))->assertForbidden();

        $this->post('/logout');
        $this->get($bookingUrl)->assertOk()->assertSee('Booking Servis Online', false);
        $this->post($bookingUrl, [
            'customer_name' => 'Rina', 'phone' => '081299990000', 'plate_number' => 'b 5555 bk',
            'brand' => 'Suzuki Ertiga', 'complaint' => 'Servis berkala 40rb km', 'preferred_date' => now()->addDays(2)->toDateString(), 'preferred_time' => '09:30',
        ])->assertRedirect();
        $booking = $this->withProductPdo($tenant, 'pos-bengkel', fn (\PDO $pdo) => $pdo->query('SELECT * FROM service_bookings LIMIT 1')->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame('pending', $booking['status']);
        $this->assertSame('B 5555 BK', $booking['plate_number']);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.bengkel.booking_created', 'recipient' => '081299990000',
        ], 'central');
        $this->assertStringContainsString('Booking '.$booking['number'], (string) session('success'));

        // Login kembali sebagai owner untuk konfirmasi + konversi.
        $this->post('/login', ['email' => 'ui_bengkel_book@vertical.test', 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->get('/app/workspace/vertical/pos-bengkel')->assertOk()->assertSee($booking['number'], false);

        $this->post(route('workspace.vertical.bengkel.booking.confirm', $booking['id']))
            ->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHas('success');
        $this->assertSame('confirmed', $this->withProductPdo($tenant, 'pos-bengkel', fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM service_bookings LIMIT 1')->fetchColumn()));

        $this->post(route('workspace.vertical.bengkel.booking.convert', $booking['id']), [
            'labor_name' => 'Jasa servis berkala', 'labor_price' => 100000,
        ])->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHas('success');
        $after = $this->withProductPdo($tenant, 'pos-bengkel', fn (\PDO $pdo) => [
            'booking' => $pdo->query('SELECT * FROM service_bookings LIMIT 1')->fetch(\PDO::FETCH_ASSOC),
            'wo' => $pdo->query('SELECT * FROM work_orders LIMIT 1')->fetch(\PDO::FETCH_ASSOC),
            'items' => (int) $pdo->query('SELECT COUNT(*) FROM work_order_items')->fetchColumn(),
        ]);
        $this->assertSame('converted', $after['booking']['status']);
        $this->assertSame((int) $after['wo']['id'], (int) $after['booking']['work_order_id']);
        $this->assertSame('draft', $after['wo']['status']);
        $this->assertSame(111000, (int) $after['wo']['estimated_total']);
        $this->assertSame(1, $after['items']);
        $this->assertStringContainsString('Servis berkala', (string) $after['wo']['complaint']);

        // Booking converted tidak bisa dikonfirmasi/diubah lagi.
        $this->post(route('workspace.vertical.bengkel.booking.cancel', $booking['id']))
            ->assertRedirect(route('workspace.vertical.show', 'pos-bengkel'))->assertSessionHasErrors('vertical');
    }

    public function test_resto_public_table_reservation_flow_and_conflict_validation(): void
    {
        $tenant = $this->provisionAndLogin('pos-resto', 'ui_resto_resv', 'ui_resto_resv@vertical.test');
        $model = Product::where('slug', 'pos-resto')->firstOrFail();
        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $model->getKey())->firstOrFail();
        $vapid = \App\Services\Saas\WebPushService::generateKeyPair();
        config([
            'saas.web_push.private_key' => $vapid['private_key'],
            'saas.web_push.public_key' => $vapid['public_key'],
        ]);
        $this->post(route('workspace.vertical.resto.table.store'), ['code' => 'R01', 'name' => 'Meja VIP', 'area' => 'Indoor', 'capacity' => 4]);
        $tableId = $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM resto_tables LIMIT 1')->fetchColumn());

        $this->get('/app/workspace/vertical/pos-resto')->assertOk()->assertSee('Link Reservasi Online', false);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.resto.reservation', now()->addDay(), ['productTenant' => $pt->slug]);
        $this->get(route('vertical.public.resto.reservation', ['productTenant' => $pt->slug]))->assertForbidden();

        $this->post('/logout');
        $this->get($url)->assertOk()->assertSee('Reservasi Meja Online', false)->assertSee('R01 - Meja VIP', false)
            ->assertSee('pushEnableBtn', false)->assertSee('vapid-public-key', false)
            ->assertSee('app-assets/js/vertical-push.js', false);
        $date = now()->addDay()->toDateString();
        $payload = [
            'customer_name' => 'Dewi', 'phone' => '081377770000', 'email' => 'dewi@contoh.id', 'table_id' => $tableId,
            'party_size' => 4, 'reserved_date' => $date, 'reserved_time' => '19:00', 'notes' => 'Meja dekat jendela',
        ];
        $this->post($url, $payload)->assertRedirect()->assertSessionHas('success');
        $resv = $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => $pdo->query('SELECT * FROM reservations LIMIT 1')->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame('booked', $resv['status']);
        $this->assertSame('dewi@contoh.id', $resv['email']);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.resto.reservation_created',
            'channel' => 'email', 'recipient' => 'dewi@contoh.id',
        ], 'central');
        $this->assertSame('reserved', $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM resto_tables LIMIT 1')->fetchColumn()));
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.resto.reservation_created', 'recipient' => '081377770000',
        ], 'central');

        // Bentrok jadwal ±2 jam ditolak.
        $this->post($url, array_merge($payload, ['reserved_time' => '20:00']))->assertSessionHasErrors('table_id');
        $this->assertSame(1, $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn()));
        // Kapasitas kurang ditolak.
        $this->post($url, array_merge($payload, ['reserved_time' => '22:00', 'party_size' => 8]))->assertSessionHasErrors('table_id');

        // Owner menandai duduk lalu batal.
        $this->post('/login', ['email' => 'ui_resto_resv@vertical.test', 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->get('/app/workspace/vertical/pos-resto')->assertOk()->assertSee('Dewi', false)->assertSee('Meja VIP', false);
        $this->post(route('workspace.vertical.resto.reservation.status', $resv['id']), ['status' => 'seated'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.resto.reservation_status',
            'channel' => 'email', 'recipient' => 'dewi@contoh.id',
        ], 'central');
        $this->assertSame('seated', $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM reservations LIMIT 1')->fetchColumn()));
        $this->assertSame('occupied', $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM resto_tables LIMIT 1')->fetchColumn()));
        $this->post(route('workspace.vertical.resto.reservation.status', $resv['id']), ['status' => 'cancelled'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-resto'))->assertSessionHas('success');
        $this->assertSame('available', $this->withProductPdo($tenant, 'pos-resto', fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM resto_tables LIMIT 1')->fetchColumn()));
        $this->post(route('workspace.vertical.resto.reservation.status', $resv['id']), ['status' => 'seated'])
            ->assertSessionHasErrors('vertical');
    }

    public function test_vertical_status_change_sends_whatsapp_outbox_for_laundry_and_bengkel(): void
    {
        config(['saas.whatsapp_endpoint' => 'https://wa.contoh.id/send', 'saas.whatsapp_token' => 'token-uji']);
        \Illuminate\Support\Facades\Http::fake();

        // Laundry: order dengan nomor WA pelanggan -> notifikasi tiap transisi.
        $tenant = $this->provisionAndLogin('pos-laundry', 'ui_laundry_wa', 'ui_laundry_wa@vertical.test');
        $this->post(route('workspace.vertical.laundry.service.store'), [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'estimated_hours' => 24,
        ]);
        $serviceId = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_services LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.laundry.order.store'), [
            'laundry_service_id' => $serviceId, 'qty' => 2, 'customer_name' => 'Siti', 'customer_phone' => '081234500001',
        ])->assertSessionHas('success');
        $orderId = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_orders LIMIT 1')->fetchColumn());
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.laundry.status_changed', 'channel' => 'whatsapp',
            'recipient' => '081234500001', 'status' => 'sent',
        ], 'central');

        $this->post(route('workspace.vertical.laundry.order.transition', $orderId), ['status' => 'washing'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.laundry.status_changed', 'recipient' => '081234500001', 'status' => 'sent',
        ], 'central');
        $this->assertSame(2, \App\Models\Saas\SaasNotification::where('tenant_id', $tenant->getKey())
            ->where('event', 'vertical.laundry.status_changed')->count());
        $payload = \App\Models\Saas\SaasNotification::where('event', 'vertical.laundry.status_changed')->latest('id')->firstOrFail()->payload;
        $this->assertStringContainsString('/tracking/', (string) ($payload['tracking_url'] ?? ''));
        \Illuminate\Support\Facades\Http::assertSent(function ($request) {
            return $request->url() === 'https://wa.contoh.id/send';
        });

        // Bengkel: transisi ke estimated mengirim link approval.
        $this->post('/logout');
        $tenant2 = $this->provisionAndLogin('pos-bengkel', 'ui_bengkel_wa', 'ui_bengkel_wa@vertical.test');
        $this->post(route('workspace.vertical.bengkel.work-order.store'), [
            'customer_name' => 'Budi', 'phone' => '081234500002', 'plate_number' => 'B 9876 WA', 'brand' => 'Honda',
            'labor_name' => 'Jasa servis', 'labor_price' => 100000,
        ])->assertSessionHas('success');
        $woId = $this->withProductPdo($tenant2, 'pos-bengkel', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM work_orders LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.bengkel.work-order.transition', $woId), ['status' => 'estimated'])
            ->assertSessionHas('success');
        $notif = \App\Models\Saas\SaasNotification::where('tenant_id', $tenant2->getKey())
            ->where('event', 'vertical.bengkel.status_changed')->latest('id')->firstOrFail();
        $this->assertSame('081234500002', $notif->recipient);
        $this->assertStringContainsString('/approval/', (string) ($notif->payload['approval_url'] ?? ''));
        $this->assertStringContainsString('Setujui/tolak', (string) $notif->body);
    }

    public function test_bengkel_and_laundry_public_links_have_qr_pages(): void
    {
        $tenant = $this->provisionAndLogin('pos-bengkel', 'ui_bengkel_qr', 'ui_bengkel_qr@vertical.test');
        $this->get('/app/workspace/vertical/pos-bengkel')->assertOk()
            ->assertSee('Cetak QR Booking', false)->assertSee('alt="QR Booking Servis"', false);
        $this->get(route('workspace.vertical.bengkel.booking.qr'))->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false)->assertSee('/booking/', false);
        $this->post(route('workspace.vertical.bengkel.work-order.store'), [
            'customer_name' => 'Budi QR', 'phone' => '081200001111', 'plate_number' => 'B 1111 QR',
            'brand' => 'Honda', 'labor_name' => 'Jasa servis', 'labor_price' => 100000,
        ])->assertSessionHas('success');
        $woId = $this->withProductPdo($tenant, 'pos-bengkel', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM work_orders LIMIT 1')->fetchColumn());
        $this->get(route('workspace.vertical.bengkel.work-order.qr', $woId))->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false)->assertSee('/approval/', false);

        $this->post('/logout');
        $tenant2 = $this->provisionAndLogin('pos-laundry', 'ui_laundry_qr', 'ui_laundry_qr@vertical.test');
        $this->post(route('workspace.vertical.laundry.service.store'), [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'estimated_hours' => 24,
        ])->assertSessionHas('success');
        $serviceId = $this->withProductPdo($tenant2, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_services LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.laundry.order.store'), [
            'laundry_service_id' => $serviceId, 'qty' => 2, 'customer_name' => 'Siti QR', 'customer_phone' => '081234567890',
        ])->assertSessionHas('success');
        $orderId = $this->withProductPdo($tenant2, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_orders LIMIT 1')->fetchColumn());
        $this->get(route('workspace.vertical.laundry.order.qr', $orderId))->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false)->assertSee('/tracking/', false);
    }

    public function test_vertical_push_device_tokens_filtered_per_customer_and_sent_to_push_endpoint(): void
    {
        config(['saas.push_endpoint' => 'https://push.contoh.id/send']);
        \Illuminate\Support\Facades\Http::fake();
        \Illuminate\Support\Facades\Mail::fake();

        $tenant = $this->provisionAndLogin('pos-laundry', 'ui_laundry_push', 'ui_laundry_push@vertical.test');
        $this->post(route('workspace.vertical.laundry.service.store'), [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'estimated_hours' => 24,
        ]);
        $serviceId = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_services LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.laundry.order.store'), [
            'laundry_service_id' => $serviceId, 'qty' => 2, 'customer_name' => 'Siti Push',
            'customer_phone' => '081234520001', 'customer_email' => 'siti.push@contoh.id',
        ])->assertSessionHas('success');
        $orderId = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_orders LIMIT 1')->fetchColumn());
        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-laundry'))->firstOrFail();
        $signed = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.push-token', now()->addHour(), ['productTenant' => $pt->slug]);
        $this->post('/logout');

        // Signed URL wajib.
        $this->postJson(route('vertical.public.push-token', ['productTenant' => $pt->slug]), [
            'email' => 'siti.push@contoh.id', 'token' => 'dev-tanpa-sign',
        ])->assertForbidden();

        $this->postJson($signed, ['email' => 'siti.push@contoh.id', 'token' => 'dev-siti', 'platform' => 'web'])
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('contact_type', 'email');
        $this->postJson($signed, ['phone' => '081234520001', 'token' => 'dev-phone', 'platform' => 'android'])
            ->assertOk()->assertJsonPath('contact_type', 'phone');
        $this->postJson($signed, ['email' => 'orang.lain@contoh.id', 'token' => 'dev-lain'])
            ->assertOk();
        $this->postJson($signed, ['token' => 'dev-no-contact'])->assertStatus(422);

        // Login kembali lalu transisi order -> push memakai token milik pelanggan ini saja.
        $this->post('/login', ['email' => 'ui_laundry_push@vertical.test', 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->post(route('workspace.vertical.laundry.order.transition', $orderId), ['status' => 'washing'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-laundry'))->assertSessionHas('success');

        $push = \App\Models\Saas\SaasNotification::where('tenant_id', $tenant->getKey())
            ->where('channel', 'push')->latest('id')->firstOrFail();
        $tokens = (array) ($push->payload['device_tokens'] ?? []);
        $this->assertContains('dev-siti', $tokens);
        $this->assertContains('dev-phone', $tokens);
        $this->assertNotContains('dev-lain', $tokens);
        \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($tokens) {
            if ($request->url() !== 'https://push.contoh.id/send') {
                return false;
            }
            $sent = $request->data()['device_tokens'] ?? [];

            return in_array('dev-siti', $sent, true) && ! in_array('dev-lain', $sent, true);
        });
    }

    public function test_vertical_customer_notifications_email_and_push_outbox(): void
    {
        config(['saas.push_endpoint' => 'https://push.contoh.id/send']);
        \Illuminate\Support\Facades\Http::fake();
        \Illuminate\Support\Facades\Mail::fake();

        // Laundry: email pelanggan tersimpan & terkirim ke outbox email + push.
        $tenant = $this->provisionAndLogin('pos-laundry', 'ui_laundry_email', 'ui_laundry_email@vertical.test');
        $this->post(route('workspace.vertical.laundry.service.store'), [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'estimated_hours' => 24,
        ]);
        $serviceId = $this->withProductPdo($tenant, 'pos-laundry', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_services LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.laundry.order.store'), [
            'laundry_service_id' => $serviceId, 'qty' => 2, 'customer_name' => 'Siti',
            'customer_phone' => '081234510001', 'customer_email' => 'siti@contoh.id',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.laundry.status_changed',
            'channel' => 'email', 'recipient' => 'siti@contoh.id', 'status' => 'sent',
        ], 'central');
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'vertical.laundry.status_changed',
            'channel' => 'push', 'status' => 'sent',
        ], 'central');
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request->url() === 'https://push.contoh.id/send');

        // Bengkel booking online: email disimpan & notifikasi email terkirim.
        $this->post('/logout');
        $tenant2 = $this->provisionAndLogin('pos-bengkel', 'ui_bengkel_email', 'ui_bengkel_email@vertical.test');
        $pt = ProductTenant::where('tenant_id', $tenant2->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-bengkel'))->firstOrFail();
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel.booking', now()->addDay(), ['productTenant' => $pt->slug]);
        $this->post('/logout');
        $this->post($url, [
            'customer_name' => 'Budi', 'phone' => '081234510002', 'email' => 'budi@contoh.id',
            'plate_number' => 'B 1234 EM', 'brand' => 'Honda', 'complaint' => 'Servis rutin',
        ])->assertRedirect()->assertSessionHas('success');
        $booking = $this->withProductPdo($tenant2, 'pos-bengkel', fn (\PDO $pdo) => $pdo->query('SELECT * FROM service_bookings LIMIT 1')->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame('budi@contoh.id', $booking['email']);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant2->getKey(), 'event' => 'vertical.bengkel.booking_created',
            'channel' => 'email', 'recipient' => 'budi@contoh.id', 'status' => 'sent',
        ], 'central');
        $this->assertSame(2, \App\Models\Saas\SaasNotification::where('channel', 'email')->where('status', 'sent')
            ->whereIn('event', ['vertical.laundry.status_changed', 'vertical.bengkel.booking_created'])->count());
    }

    public function test_workspace_vertical_apotek_interaction_warning_and_batch_recall_skipped_by_fefo(): void
    {
        $tenant = $this->provisionAndLogin('pos-apotek', 'ui_apotek_int', 'ui_apotek_int@vertical.test', 'apoteker');
        $this->get('/app/workspace/vertical/pos-apotek')->assertOk()->assertSee('Peringatan Interaksi Obat', false);

        foreach ([['WARF-2', 'Warfarin 2mg', 5000], ['ASP-80', 'Aspirin 80mg', 1000]] as [$sku, $name, $price]) {
            $this->post(route('workspace.vertical.apotek.medicine.store'), [
                'sku' => $sku, 'name' => $name, 'unit' => 'tablet', 'price' => $price,
            ])->assertSessionHas('success');
        }
        $ids = $this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => [
            'warf' => (int) $pdo->query("SELECT id FROM medicines WHERE sku = 'WARF-2'")->fetchColumn(),
            'asp' => (int) $pdo->query("SELECT id FROM medicines WHERE sku = 'ASP-80'")->fetchColumn(),
        ]);

        $this->post(route('workspace.vertical.apotek.interaction.store'), [
            'medicine_a_id' => $ids['warf'], 'medicine_b_id' => $ids['asp'],
            'severity' => 'major', 'note' => 'Risiko perdarahan meningkat',
        ])->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $this->get('/app/workspace/vertical/pos-apotek')->assertOk()
            ->assertSee('Warfarin 2mg + Aspirin 80mg', false)
            ->assertSee('Risiko perdarahan meningkat', false);

        $this->post(route('workspace.vertical.apotek.prescription.store'), [
            'patient_name' => 'Siti', 'doctor_name' => 'dr. Ahmad',
            'medicine_id' => $ids['warf'], 'quantity' => 5, 'dosage' => '2x1',
            'medicine_id_2' => $ids['asp'], 'quantity_2' => 5, 'dosage_2' => '1x1',
        ])->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))
            ->assertSessionHas('success');
        $this->assertStringContainsString('Peringatan interaksi', (string) session('success'));
        $rxId = $this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM prescriptions LIMIT 1')->fetchColumn());

        $this->post(route('workspace.vertical.apotek.prescription.validate', $rxId))
            ->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $this->assertStringContainsString('WARF-2', str_replace('Warfarin 2mg', 'WARF-2', (string) session('success')));

        // Batch recall: FEFO melewati batch recalled.
        foreach ([['B-RECALL', '2027-01-01', 5], ['B-OK', '2028-01-01', 10]] as [$batch, $exp, $qty]) {
            $this->post(route('workspace.vertical.apotek.batch.store'), [
                'medicine_id' => $ids['warf'], 'batch_number' => $batch, 'expired_date' => $exp,
                'quantity' => $qty, 'cost_price' => 3000,
            ])->assertSessionHas('success');
        }
        $batches = $this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => [
            'recall' => (int) $pdo->query("SELECT id FROM medicine_batches WHERE batch_number = 'B-RECALL'")->fetchColumn(),
            'ok' => (int) $pdo->query("SELECT id FROM medicine_batches WHERE batch_number = 'B-OK'")->fetchColumn(),
        ]);
        $this->post(route('workspace.vertical.apotek.batch.recall', $batches['recall']), ['reason' => 'Recall produsen'])
            ->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $this->get('/app/workspace/vertical/pos-apotek')->assertOk()
            ->assertSee('RECALLED', false)->assertSee('Recall produsen', false);

        // Dispensing FEFO harus melewati B-RECALL dan memakai B-OK.
        $this->post(route('workspace.vertical.apotek.batch.store'), [
            'medicine_id' => $ids['asp'], 'batch_number' => 'B-ASP', 'expired_date' => '2028-01-01',
            'quantity' => 10, 'cost_price' => 500,
        ])->assertSessionHas('success');
        $this->post(route('workspace.vertical.apotek.prescription.dispense', $rxId))
            ->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $qty = $this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => [
            'recall' => (float) $pdo->query("SELECT quantity FROM medicine_batches WHERE batch_number = 'B-RECALL'")->fetchColumn(),
            'ok' => (float) $pdo->query("SELECT quantity FROM medicine_batches WHERE batch_number = 'B-OK'")->fetchColumn(),
            'asp' => (float) $pdo->query("SELECT quantity FROM medicine_batches WHERE batch_number = 'B-ASP'")->fetchColumn(),
        ]);
        $this->assertSame(5.0, $qty['recall']);
        $this->assertSame(5.0, $qty['ok']);
        $this->assertSame(5.0, $qty['asp']);

        // Pulihkan batch dari recall + audit.
        $this->post(route('workspace.vertical.apotek.batch.unrecall', $batches['recall']))
            ->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $this->assertNull($this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => $pdo->query("SELECT recalled_at FROM medicine_batches WHERE batch_number = 'B-RECALL'")->fetchColumn() ?: null));
        $this->assertDatabaseHas('saas_audit_logs', ['tenant_id' => $tenant->getKey(), 'action' => 'apotek.batch_unrecalled'], 'central');
    }

    public function test_workspace_vertical_apotek_ui_prescription_validation_and_fefo(): void
    {
        $tenant = $this->provisionAndLogin('pos-apotek', 'ui_apotek', 'ui_apotek@vertical.test', 'apoteker');
        $this->get('/app/workspace/vertical/pos-apotek')->assertOk()
            ->assertSee('POS Apotek', false)->assertSee('Resep Baru', false);

        $this->post(route('workspace.vertical.apotek.medicine.store'), [
            'sku' => 'PARA-500', 'name' => 'Paracetamol 500mg', 'unit' => 'tablet', 'price' => 1500,
        ])->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $medId = $this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM medicines LIMIT 1')->fetchColumn());

        foreach ([['B-LATE', '2027-12-31', 5], ['B-EARLY', '2027-01-01', 3], ['B-EXP', '2020-01-01', 10]] as [$batch, $exp, $qty]) {
            $this->post(route('workspace.vertical.apotek.batch.store'), [
                'medicine_id' => $medId, 'batch_number' => $batch, 'expired_date' => $exp, 'quantity' => $qty, 'cost_price' => 600,
            ])->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        }
        $this->get('/app/workspace/vertical/pos-apotek')->assertOk()->assertSee('B-EARLY', false)->assertSee('B-EXP', false);

        $this->post(route('workspace.vertical.apotek.prescription.store'), [
            'patient_name' => 'Siti', 'doctor_name' => 'dr. Ahmad', 'medicine_id' => $medId,
            'quantity' => 7, 'dosage' => '3x1',
        ])->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $rxId = $this->withProductPdo($tenant, 'pos-apotek', fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM prescriptions LIMIT 1')->fetchColumn());

        $this->post(route('workspace.vertical.apotek.prescription.validate', $rxId))
            ->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');
        $this->post(route('workspace.vertical.apotek.prescription.dispense', $rxId))
            ->assertRedirect(route('workspace.vertical.show', 'pos-apotek'))->assertSessionHas('success');

        $result = $this->withProductPdo($tenant, 'pos-apotek', function (\PDO $pdo) {
            return [
                'status' => (string) $pdo->query('SELECT status FROM prescriptions LIMIT 1')->fetchColumn(),
                'logs' => (int) $pdo->query('SELECT COUNT(*) FROM dispensing_logs')->fetchColumn(),
                'late' => (float) $pdo->query("SELECT quantity FROM medicine_batches WHERE batch_number = 'B-LATE'")->fetchColumn(),
                'expired' => (float) $pdo->query("SELECT quantity FROM medicine_batches WHERE batch_number = 'B-EXP'")->fetchColumn(),
            ];
        });
        $this->assertSame('dispensed', $result['status']);
        $this->assertSame(2, $result['logs']);
        $this->assertSame(1.0, $result['late']); // 3 B-EARLY + 4 dari B-LATE (7) -> sisa 1
        $this->assertSame(10.0, $result['expired']);
        $this->get('/app/workspace/vertical/pos-apotek')->assertOk()->assertSee('dispensed', false);
    }
}
