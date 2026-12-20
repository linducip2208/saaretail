<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\EventInbox;
use App\Models\Saas\FinancialEntry;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;

/**
 * API operasional 4 produk vertikal (/api/v1/vertical/{product}/...):
 * auth token tenant + X-Tenant-Slug, entitlement/langganan, ProductTenant DB terisolasi.
 */
class VerticalApiTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
    }

    /** @return array<string,string> */
    private function registerAndLogin(string $product, string $slug, string $email): array
    {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->post('/daftar', [
            'company_name' => 'PT '.$product.' API', 'slug' => $slug,
            'owner_name' => 'Owner '.$product, 'owner_email' => $email,
            'password' => 'rahasia12345', 'plan_slug' => 'starter',
            'product_slug' => $product, 'billing_cycle' => 'monthly',
        ])->assertOk();
        GlobalUser::where('email', $email)->firstOrFail()->update(['email_verified_at' => now()]);
        $login = $this->postJson('/api/v1/login', [
            'email' => $email, 'password' => 'rahasia12345', 'tenant_slug' => $slug,
        ])->assertOk();
        $token = (string) $login->json('token');
        $this->assertNotSame('', $token);
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => $slug, 'Accept' => 'application/json'];
    }

    public function test_resto_vertical_api_full_order_kitchen_and_payment_flow(): void
    {
        $headers = $this->registerAndLogin('pos-resto', 'api_resto', 'api_resto@vertical.test');
        $api = $this->withHeaders($headers);

        $api->getJson('/api/v1/vertical/pos-resto/summary')->assertOk()
            ->assertJsonPath('data.product', 'pos-resto')
            ->assertJsonPath('data.counts.resto_orders', 0);

        $table = $api->postJson('/api/v1/vertical/pos-resto/tables', [
            'code' => 'M01', 'name' => 'Meja 01', 'area' => 'Indoor', 'capacity' => 4,
        ])->assertCreated()->json('data.id');
        $tea = $api->postJson('/api/v1/vertical/pos-resto/menu-items', [
            'name' => 'Es Teh', 'price' => 8000, 'station' => 'bar',
        ])->assertCreated()->json('data.id');
        $rice = $api->postJson('/api/v1/vertical/pos-resto/menu-items', [
            'name' => 'Nasi Goreng', 'price' => 25000, 'station' => 'grill', 'category_name' => 'Makanan',
        ])->assertCreated()->json('data.id');
        $api->getJson('/api/v1/vertical/pos-resto/menu')->assertOk()->assertJsonCount(2, 'data');
        $api->getJson('/api/v1/vertical/pos-resto/tables')->assertOk()->assertJsonPath('data.0.code', 'M01');

        // Validasi: order tanpa item ditolak 422.
        $api->postJson('/api/v1/vertical/pos-resto/orders', ['guests' => 2])->assertStatus(422)->assertJsonValidationErrors('items');

        $order = $api->postJson('/api/v1/vertical/pos-resto/orders', [
            'table_id' => $table, 'guests' => 2, 'items' => [
                ['menu_item_id' => $rice, 'name' => 'Nasi Goreng', 'quantity' => 2, 'unit_price' => 25000, 'station' => 'grill'],
                ['menu_item_id' => $tea, 'name' => 'Es Teh', 'quantity' => 2, 'unit_price' => 8000, 'station' => 'bar'],
            ],
        ])->assertCreated()->json('data');
        $this->assertSame(66000, $order['subtotal']);
        $this->assertSame(3300, $order['service_charge']);
        $this->assertSame(6930, $order['tax']);
        $this->assertSame(76230, $order['total']);
        $this->assertCount(2, $order['kitchen_ticket_ids']);
        $api->getJson('/api/v1/vertical/pos-resto/tables')->assertJsonPath('data.0.status', 'occupied');

        $ticket = $order['kitchen_ticket_ids'][0];
        foreach (['firing', 'preparing', 'ready'] as $status) {
            $api->postJson('/api/v1/vertical/pos-resto/kitchen/'.$ticket.'/transition', ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
        }
        foreach (['confirmed', 'preparing', 'ready', 'served'] as $status) {
            $api->postJson('/api/v1/vertical/pos-resto/orders/'.$order['order_id'].'/transition', ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
        }
        $api->postJson('/api/v1/vertical/pos-resto/orders/'.$order['order_id'].'/pay', ['paid_amount' => 70000])
            ->assertStatus(422)->assertJsonPath('code', 'PAYMENT_INSUFFICIENT');
        $api->postJson('/api/v1/vertical/pos-resto/orders/'.$order['order_id'].'/pay', ['paid_amount' => 80000])
            ->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.paid_total', 80000);

        // Pembayaran otomatis menerbitkan event domain ke ledger konsolidasi.
        $restoTenant = Tenant::where('slug', 'api_resto')->firstOrFail();
        $restoEvent = EventInbox::where('company_tenant_id', $restoTenant->getKey())
            ->where('event_type', 'resto.order.completed')->first();
        $this->assertNotNull($restoEvent, 'resto.order.completed otomatis tidak terkirim');
        $this->assertEquals(66000, (float) $restoEvent->payload['gross_sales']);
        $this->assertTrue(FinancialEntry::where('company_tenant_id', $restoTenant->getKey())
            ->where('entry_type', 'gross_sales')->where('amount', 66000)->exists());

        $api->getJson('/api/v1/vertical/pos-resto/tables')->assertJsonPath('data.0.status', 'available');
        $api->getJson('/api/v1/vertical/pos-resto/orders')->assertOk()->assertJsonPath('data.0.status', 'paid');

        // Transisi tidak valid setelah paid ditolak 422.
        $api->postJson('/api/v1/vertical/pos-resto/orders/'.$order['order_id'].'/transition', ['status' => 'preparing'])
            ->assertStatus(422)->assertJsonPath('code', 'INVALID_ORDER_TRANSITION');
    }

    public function test_bengkel_and_laundry_vertical_api_flows(): void
    {
        $bengkel = $this->registerAndLogin('pos-bengkel', 'api_bengkel', 'api_bengkel@vertical.test');
        $api = $this->withHeaders($bengkel);
        $api->getJson('/api/v1/vertical/pos-bengkel/summary')->assertOk()->assertJsonPath('data.product', 'pos-bengkel');
        $wo = $api->postJson('/api/v1/vertical/pos-bengkel/work-orders', [
            'customer_name' => 'Budi', 'phone' => '08123456789', 'plate_number' => 'B 1234 XYZ', 'brand' => 'Toyota',
            'discount' => 20000, 'items' => [
                ['type' => 'labor', 'name' => 'Jasa servis', 'price' => 150000, 'qty' => 1],
                ['type' => 'part', 'name' => 'Oli', 'price' => 75000, 'qty' => 2],
            ],
        ])->assertCreated()->json('data');
        $this->assertSame(310800, $wo['total']);
        $woId = $wo['work_order_id'];
        $api->postJson('/api/v1/vertical/pos-bengkel/work-orders/'.$woId.'/items', [
            'type' => 'labor', 'name' => 'Servis AC', 'qty' => 1, 'unit_price' => 50000,
        ])->assertCreated()->assertJsonPath('data.estimated_total', 388500);
        $api->postJson('/api/v1/vertical/pos-bengkel/work-orders/'.$woId.'/transition', ['status' => 'estimated'])->assertOk();
        $api->postJson('/api/v1/vertical/pos-bengkel/work-orders/'.$woId.'/transition', ['status' => 'approved'])
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $api->postJson('/api/v1/vertical/pos-bengkel/work-orders/'.$woId.'/transition', ['status' => 'in_progress'])->assertOk();
        $api->postJson('/api/v1/vertical/pos-bengkel/work-orders/'.$woId.'/transition', ['status' => 'paid'])
            ->assertStatus(422)->assertJsonPath('code', 'INVALID_WORK_ORDER_TRANSITION');
        foreach (['qc', 'completed', 'invoiced'] as $status) {
            $api->postJson('/api/v1/vertical/pos-bengkel/work-orders/'.$woId.'/transition', ['status' => $status])->assertOk();
        }
        $bengkelTenant = Tenant::where('slug', 'api_bengkel')->firstOrFail();
        $this->assertTrue(EventInbox::where('company_tenant_id', $bengkelTenant->getKey())
            ->where('event_type', 'workshop.service.invoiced')->exists(), 'workshop.service.invoiced otomatis tidak terkirim');
        $api->getJson('/api/v1/vertical/pos-bengkel/work-orders')->assertOk()
            ->assertJsonPath('data.0.customer_name', 'Budi')->assertJsonPath('data.0.plate_number', 'B 1234 XYZ');

        $laundry = $this->registerAndLogin('pos-laundry', 'api_laundry', 'api_laundry@vertical.test');
        $api = $this->withHeaders($laundry);
        $svc = $api->postJson('/api/v1/vertical/pos-laundry/services', [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000,
        ])->assertCreated()->json('data.id');
        $order = $api->postJson('/api/v1/vertical/pos-laundry/orders', [
            'express' => true, 'deposit' => 20000, 'pickup_delivery' => true, 'address' => 'Jl. Merdeka 1',
            'items' => [
                ['laundry_service_id' => $svc, 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'qty' => 3.5],
                ['name' => 'Paket Bedcover', 'type' => 'package', 'price' => 25000, 'qty' => 1],
            ],
        ])->assertCreated()->json('data');
        $this->assertSame(74250, $order['total']);
        $this->assertSame(54250, $order['remaining']);
        $api->postJson('/api/v1/vertical/pos-laundry/orders/'.$order['order_id'].'/pickup', [
            'type' => 'delivery', 'courier_name' => 'Kurir Andi', 'scheduled_at' => '2026-12-20 10:00:00',
        ])->assertCreated()->assertJsonPath('data.pickup_id', 1);
        foreach (['washing', 'drying', 'ironing', 'packing', 'qc', 'ready', 'delivered', 'paid'] as $status) {
            $api->postJson('/api/v1/vertical/pos-laundry/orders/'.$order['order_id'].'/transition', ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
        }
        $api->getJson('/api/v1/vertical/pos-laundry/orders')->assertOk()->assertJsonPath('data.0.remaining', 0);
        $laundryTenant = Tenant::where('slug', 'api_laundry')->firstOrFail();
        $laundryEvent = EventInbox::where('company_tenant_id', $laundryTenant->getKey())
            ->where('event_type', 'laundry.order.completed')->first();
        $this->assertNotNull($laundryEvent, 'laundry.order.completed otomatis tidak terkirim');
        $this->assertEquals(74250, (float) $laundryEvent->payload['gross_sales']);
        $api->postJson('/api/v1/vertical/pos-laundry/orders/'.$order['order_id'].'/transition', ['status' => 'washing'])
            ->assertStatus(422)->assertJsonPath('code', 'INVALID_LAUNDRY_TRANSITION');
    }

    public function test_apotek_vertical_api_guard_fefo_and_entitlement_isolation(): void
    {
        $headers = $this->registerAndLogin('pos-apotek', 'api_apotek', 'api_apotek@vertical.test');
        $api = $this->withHeaders($headers);
        $api->getJson('/api/v1/vertical/pos-apotek/summary')->assertOk()->assertJsonPath('data.product', 'pos-apotek');

        $medicineId = $api->postJson('/api/v1/vertical/pos-apotek/medicines', [
            'sku' => 'PARA-500', 'name' => 'Paracetamol 500mg', 'unit' => 'tablet', 'price' => 1500,
        ])->assertCreated()->json('data.id');
        foreach ([
            ['B-LATE', '2027-12-31', 5], ['B-EARLY', '2027-01-01', 3], ['B-EXP', '2020-01-01', 10],
        ] as [$batch, $exp, $qty]) {
            $api->postJson('/api/v1/vertical/pos-apotek/batches', [
                'medicine_id' => $medicineId, 'batch_number' => $batch, 'expired_date' => $exp, 'quantity' => $qty, 'cost_price' => 600,
            ])->assertCreated();
        }
        $api->getJson('/api/v1/vertical/pos-apotek/batches')->assertOk()->assertJsonCount(3, 'data');
        $api->getJson('/api/v1/vertical/pos-apotek/expiring?today=2026-12-19&days=30')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.batch_number', 'B-EARLY');

        $rx = $api->postJson('/api/v1/vertical/pos-apotek/prescriptions', [
            'patient_name' => 'Siti', 'doctor_name' => 'dr. Ahmad',
            'items' => [[
                'medicine_id' => $medicineId, 'medicine_name' => 'Paracetamol 500mg',
                'dosage' => '3x1', 'quantity' => 8, 'unit_price' => 1500,
            ]],
        ])->assertCreated()->json('data');
        $this->assertSame(12000, $rx['total']);

        // Role owner (bukan apoteker/farmasis) ditolak guard workflow.
        $api->postJson('/api/v1/vertical/pos-apotek/prescriptions/'.$rx['prescription_id'].'/validate')
            ->assertStatus(422)->assertJsonPath('code', 'PHARMACIST_REQUIRED');

        // Ubah role user tenant menjadi apoteker lalu validasi + dispensing FEFO.
        $tenant = Tenant::where('slug', 'api_apotek')->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant);
        try {
            DB::connection('tenant')->table('users')->where('email', 'api_apotek@vertical.test')->update(['role' => 'apoteker']);
        } finally {
            $db->restoreCentral();
        }
        $this->app['auth']->forgetGuards();
        $api->postJson('/api/v1/vertical/pos-apotek/prescriptions/'.$rx['prescription_id'].'/validate')
            ->assertOk()->assertJsonPath('data.status', 'validated');
        $dispensed = $api->postJson('/api/v1/vertical/pos-apotek/prescriptions/'.$rx['prescription_id'].'/dispense', [
            'today' => '2026-12-19',
        ])->assertOk()->json('data');
        $this->assertSame('dispensed', $dispensed['status']);
        $this->assertCount(2, $dispensed['allocations']);
        $this->assertSame('B-EARLY', $dispensed['allocations'][0]['batch_number']);
        $this->assertSame('B-LATE', $dispensed['allocations'][1]['batch_number']);
        $apotekTenant = Tenant::where('slug', 'api_apotek')->firstOrFail();
        $apotekEvent = EventInbox::where('company_tenant_id', $apotekTenant->getKey())
            ->where('event_type', 'pharmacy.sale.dispensed')->first();
        $this->assertNotNull($apotekEvent, 'pharmacy.sale.dispensed otomatis tidak terkirim');
        $this->assertEquals(12000, (float) $apotekEvent->payload['gross_sales']);
        $this->assertEquals(4800, (float) $apotekEvent->payload['cogs']);
        $batches = collect($api->getJson('/api/v1/vertical/pos-apotek/batches')->json('data'))->keyBy('batch_number');
        $this->assertSame(0.0, (float) $batches['B-EARLY']['quantity']);
        $this->assertSame(0.0, (float) $batches['B-LATE']['quantity']);
        $this->assertSame(10.0, (float) $batches['B-EXP']['quantity']);
        $api->postJson('/api/v1/vertical/pos-apotek/batches', [
            'medicine_id' => $medicineId, 'batch_number' => 'B-SOON', 'expired_date' => '2027-01-05', 'quantity' => 4,
        ])->assertCreated();
        $api->getJson('/api/v1/vertical/pos-apotek/expiring?today=2026-12-19&days=30')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.batch_number', 'B-SOON');
        $api->getJson('/api/v1/vertical/pos-apotek/prescriptions')->assertOk()
            ->assertJsonPath('data.0.status', 'dispensed');

        // Tenant tanpa entitlement produk Apotek ditolak 403.
        $resto = $this->registerAndLogin('pos-resto', 'api_guard', 'api_guard@vertical.test');
        $this->withHeaders($resto)->getJson('/api/v1/vertical/pos-apotek/summary')
            ->assertForbidden()->assertJsonPath('code', 'PRODUCT_NOT_ENTITLED');
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/vertical/pos-apotek/summary')->assertUnauthorized();
    }
}
