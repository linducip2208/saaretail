<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use SaasCore\PosCore\Vertical\LaundryService;

/**
 * Tautan publik pelanggan vertikal via signed URL (tanpa login):
 * RestO self-order meja, Bengkel approval estimasi, Laundry tracking order.
 */
class VerticalPublicLinksTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
    }

    private function provisionAndLogin(string $product, string $slug, string $email, string $role = 'owner'): Tenant
    {
        $this->post('/daftar', [
            'company_name' => 'PT Publik '.$product, 'slug' => $slug,
            'owner_name' => 'Owner Publik', 'owner_email' => $email,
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

    private function productTenant(Tenant $tenant, string $product): ProductTenant
    {
        $model = Product::where('slug', $product)->firstOrFail();

        return ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $model->getKey())->firstOrFail();
    }

    /** @param callable(\PDO):mixed $fn */
    private function withProductPdo(ProductTenant $pt, callable $fn): mixed
    {
        $manager = app(ProductTenantDatabaseManager::class);
        $manager->use($pt);
        try {
            return $fn(DB::connection('product_tenant')->getPdo());
        } finally {
            $manager->restore();
        }
    }

    public function test_resto_self_order_signed_link_creates_order_without_login(): void
    {
        $tenant = $this->provisionAndLogin('pos-resto', 'pub_resto', 'pub_resto@test.local');
        $pt = $this->productTenant($tenant, 'pos-resto');

        $this->post(route('workspace.vertical.resto.table.store'), ['code' => 'M01', 'name' => 'Meja 01', 'area' => 'Indoor', 'capacity' => 4]);
        $this->post(route('workspace.vertical.resto.menu.store'), ['name' => 'Nasi Goreng', 'price' => 25000, 'station' => 'grill', 'category_name' => 'Makanan']);
        $ids = $this->withProductPdo($pt, fn (\PDO $pdo) => [
            'table' => (int) $pdo->query('SELECT id FROM resto_tables LIMIT 1')->fetchColumn(),
            'menu' => (int) $pdo->query('SELECT id FROM menu_items LIMIT 1')->fetchColumn(),
        ]);

        $this->get('/app/workspace/vertical/pos-resto')->assertOk()
            ->assertSee('Cetak QR', false)->assertSee('Link Pesan', false)
            ->assertSee('alt="QR M01"', false);
        $this->get(route('workspace.vertical.resto.table.qr', $ids['table']))->assertOk()
            ->assertSee('QR Meja', false)->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('/pesan/', false);

        $url = URL::temporarySignedRoute('vertical.public.resto', now()->addHour(), [
            'productTenant' => $pt->slug, 'table' => $ids['table'],
        ]);
        // Tanpa signature ditolak.
        $this->get(route('vertical.public.resto', ['productTenant' => $pt->slug, 'table' => $ids['table']]))
            ->assertForbidden();

        $this->post('/logout');
        $this->get($url)->assertOk()
            ->assertSee('Self-order', false)
            ->assertSee('Meja 01', false)
            ->assertSee('Nasi Goreng', false);

        $this->post($url, ['guests' => 2, 'qty' => [$ids['menu'] => 2]])->assertRedirect();
        $order = $this->withProductPdo($pt, fn (\PDO $pdo) => $pdo->query('SELECT * FROM resto_orders ORDER BY id DESC LIMIT 1')->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame('open', $order['status']);
        $this->assertSame(57750, (int) $order['total']); // 50.000 + service 2.500 + pajak 5.250
        $this->assertSame('occupied', $this->withProductPdo($pt, fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM resto_tables LIMIT 1')->fetchColumn()));

        // Qty kosong ditolak.
        $this->post($url, ['guests' => 2, 'qty' => [$ids['menu'] => 0]])->assertSessionHasErrors('qty');
        $this->assertSame(1, $this->withProductPdo($pt, fn (\PDO $pdo) => (int) $pdo->query('SELECT COUNT(*) FROM resto_orders')->fetchColumn()));
    }

    public function test_bengkel_approval_signed_link_keeps_public_secure_and_updates_work_order(): void
    {
        $tenant = $this->provisionAndLogin('pos-bengkel', 'pub_bengkel', 'pub_bengkel@test.local');
        $pt = $this->productTenant($tenant, 'pos-bengkel');

        $this->post(route('workspace.vertical.bengkel.work-order.store'), [
            'customer_name' => 'Budi', 'phone' => '08123456789', 'plate_number' => 'B 1234 XYZ', 'brand' => 'Toyota',
            'labor_name' => 'Jasa servis', 'labor_price' => 150000,
            'part_name' => 'Oli', 'part_price' => 75000, 'part_qty' => 2,
        ]);
        $woId = $this->withProductPdo($pt, fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM work_orders LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.bengkel.work-order.transition', $woId), ['status' => 'estimated']);

        $this->get('/app/workspace/vertical/pos-bengkel')->assertOk()->assertSee('Link Approval', false);
        $url = URL::temporarySignedRoute('vertical.public.bengkel', now()->addHour(), [
            'productTenant' => $pt->slug, 'workOrder' => $woId,
        ]);

        $this->post('/logout');
        $this->get($url)->assertOk()
            ->assertSee('Budi', false)
            ->assertSee('B 1234 XYZ', false)
            ->assertSee('Estimasi Total', false)
            ->assertSee('Setujui', false);
        $this->get(route('vertical.public.bengkel', ['productTenant' => $pt->slug, 'workOrder' => $woId]))->assertForbidden();

        $this->post($url, ['decision' => 'approve'])->assertRedirect();
        $after = $this->withProductPdo($pt, fn (\PDO $pdo) => $pdo->query('SELECT status, approved_total FROM work_orders LIMIT 1')->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame('approved', $after['status']);
        $this->assertGreaterThan(0, (int) $after['approved_total']);

        $this->get($url)->assertOk()->assertSee('Estimasi sudah disetujui', false);
        $this->post($url, ['decision' => 'reject'])->assertSessionHasErrors('decision');
        $this->assertSame('approved', $this->withProductPdo($pt, fn (\PDO $pdo) => (string) $pdo->query('SELECT status FROM work_orders LIMIT 1')->fetchColumn()));
    }

    public function test_laundry_tracking_signed_link_shows_order_and_status_updates(): void
    {
        $tenant = $this->provisionAndLogin('pos-laundry', 'pub_laundry', 'pub_laundry@test.local');
        $pt = $this->productTenant($tenant, 'pos-laundry');

        $this->post(route('workspace.vertical.laundry.service.store'), [
            'code' => 'CK', 'name' => 'Cuci Kering', 'type' => 'weight', 'price' => 7000, 'estimated_hours' => 24,
        ]);
        $serviceId = $this->withProductPdo($pt, fn (\PDO $pdo) => (int) $pdo->query('SELECT id FROM laundry_services LIMIT 1')->fetchColumn());
        $this->post(route('workspace.vertical.laundry.order.store'), [
            'laundry_service_id' => $serviceId, 'qty' => 3.5, 'deposit' => 20000, 'express' => 1,
        ]);
        $order = $this->withProductPdo($pt, fn (\PDO $pdo) => $pdo->query('SELECT * FROM laundry_orders LIMIT 1')->fetch(\PDO::FETCH_ASSOC));

        $this->get('/app/workspace/vertical/pos-laundry')->assertOk()->assertSee('Link Tracking', false);
        $url = URL::temporarySignedRoute('vertical.public.laundry', now()->addDay(), [
            'productTenant' => $pt->slug, 'order' => $order['id'],
        ]);

        $this->post('/logout');
        $this->get($url)->assertOk()
            ->assertSee($order['number'], false)
            ->assertSee('RECEIVED', false)
            ->assertSee('Cuci Kering', false)
            ->assertSee('Sisa pembayaran', false);
        $this->get(route('vertical.public.laundry', ['productTenant' => $pt->slug, 'order' => $order['id']]))->assertForbidden();

        $this->withProductPdo($pt, fn (\PDO $pdo) => (new LaundryService($pdo))->transition((int) $order['id'], 'washing', 'operator'));
        $this->get($url)->assertOk()->assertSee('WASHING', false)->assertSee('Dikeringkan', false)->assertSee('Lunas', false);
    }
}
