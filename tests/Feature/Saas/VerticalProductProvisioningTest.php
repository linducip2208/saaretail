<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProductEntitlement;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;

/**
 * Registrasi publik /daftar untuk produk vertikal non-retail:
 * ProductSubscription trial + entitlement + ProductTenant DB terisolasi + skema domain nyata.
 */
class VerticalProductProvisioningTest extends SaasTestCase
{
    public function test_public_registration_provisions_all_vertical_products_with_isolated_schema_and_subscription(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);

        $cases = [
            'pos-resto' => [
                'tenant' => 'resto_vertical', 'owner' => 'owner_resto@vertical.test',
                'tables' => ['outlets', 'users', 'resto_tables', 'menu_categories', 'menu_items', 'reservations', 'resto_orders', 'resto_order_items', 'kitchen_tickets'],
                'domain_table' => 'resto_orders',
            ],
            'pos-bengkel' => [
                'tenant' => 'bengkel_vertical', 'owner' => 'owner_bengkel@vertical.test',
                'tables' => ['branches', 'users', 'customers', 'vehicles', 'spare_parts', 'work_orders', 'work_order_items', 'work_order_status_histories'],
                'domain_table' => 'work_orders',
            ],
            'pos-laundry' => [
                'tenant' => 'laundry_vertical', 'owner' => 'owner_laundry@vertical.test',
                'tables' => ['outlets', 'users', 'customers', 'laundry_services', 'laundry_orders', 'laundry_order_items', 'laundry_status_histories', 'laundry_pickups'],
                'domain_table' => 'laundry_orders',
            ],
            'pos-apotek' => [
                'tenant' => 'apotek_vertical', 'owner' => 'owner_apotek@vertical.test',
                'tables' => ['outlets', 'users', 'medicines', 'medicine_batches', 'prescriptions', 'prescription_items', 'dispensing_logs'],
                'domain_table' => 'medicine_batches',
            ],
        ];
        $productDbs = [];

        foreach ($cases as $productSlug => $case) {
            $this->post('/daftar', [
                'company_name' => 'PT '.$productSlug.' Vertical',
                'slug' => $case['tenant'],
                'owner_name' => 'Owner '.$productSlug,
                'owner_email' => $case['owner'],
                'password' => 'rahasia12345',
                'plan_slug' => 'starter',
                'product_slug' => $productSlug,
                'billing_cycle' => 'yearly',
            ])->assertOk();

            $tenant = Tenant::where('slug', $case['tenant'])->firstOrFail();
            $product = Product::where('slug', $productSlug)->firstOrFail();

            // ProductSubscription trial terpisah untuk aplikasi vertikal ini.
            $sub = ProductSubscription::where('tenant_id', $tenant->getKey())
                ->where('product_slug', $productSlug)->first();
            $this->assertNotNull($sub, 'ProductSubscription tidak dibuat untuk '.$productSlug);
            $this->assertSame('trial', $sub->status);
            $this->assertSame('yearly', $sub->billing_cycle);
            $this->assertNotNull($sub->trial_ends_at);
            $this->assertTrue($sub->trial_ends_at->isFuture());
            $this->assertSame($productSlug, $sub->plan?->product_slug);
            $this->assertSame('starter', $sub->plan?->slug);

            // Entitlement produk aktif.
            $ent = TenantProductEntitlement::where('tenant_id', $tenant->getKey())
                ->where('product_id', $product->getKey())->first();
            $this->assertNotNull($ent, 'Entitlement tidak dibuat untuk '.$productSlug);
            $this->assertSame('enabled', $ent->status);
            $this->assertTrue($ent->isEnabled());

            // ProductTenant DB terisolasi + health check.
            $pt = ProductTenant::where('tenant_id', $tenant->getKey())
                ->where('product_id', $product->getKey())->first();
            $this->assertNotNull($pt, 'ProductTenant tidak dibuat untuk '.$productSlug);
            $this->assertSame('active', $pt->status, 'Status provisioning '.$productSlug.': '.($pt->last_error ?? '-'));
            $this->assertSame('ok', $pt->health_status);
            $this->assertNotSame($tenant->database_name, $pt->database_name);
            $this->assertArrayNotHasKey($pt->database_name, $productDbs, 'Database produk harus unik antar produk');
            $productDbs[$pt->database_name] = $productSlug;

            // Skema domain nyata + bootstrap owner & outlet PUSAT.
            $ptDb = app(ProductTenantDatabaseManager::class);
            $ptDb->use($pt->fresh());
            try {
                $schema = DB::connection('product_tenant')->getSchemaBuilder();
                foreach ($case['tables'] as $table) {
                    $this->assertTrue($schema->hasTable($table), $productSlug.' tidak memiliki tabel '.$table);
                }
                $this->assertSame(1, DB::connection('product_tenant')->table('users')->where('email', $case['owner'])->count());
                $outletTable = $productSlug === 'pos-bengkel' ? 'branches' : 'outlets';
                $this->assertSame('PUSAT', DB::connection('product_tenant')->table($outletTable)->value('code'));

                // Tulis data domain nyata ke DB produk (isolasi data).
                if ($productSlug === 'pos-resto') {
                    $outletId = DB::connection('product_tenant')->table('outlets')->value('id');
                    DB::connection('product_tenant')->table('resto_orders')->insert([
                        'outlet_id' => $outletId, 'number' => 'RST-0001', 'order_type' => 'dine_in',
                        'status' => 'open', 'guests' => 2, 'subtotal' => 50000, 'total' => 50000,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $this->assertSame(1, DB::connection('product_tenant')->table('resto_orders')->where('number', 'RST-0001')->count());
                } elseif ($productSlug === 'pos-apotek') {
                    $outletId = DB::connection('product_tenant')->table('outlets')->value('id');
                    $medId = DB::connection('product_tenant')->table('medicines')->insertGetId([
                        'outlet_id' => $outletId, 'sku' => 'PARA-500', 'name' => 'Paracetamol 500mg',
                        'unit' => 'tablet', 'price' => 1000, 'is_controlled' => false, 'active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::connection('product_tenant')->table('medicine_batches')->insert([
                        'medicine_id' => $medId, 'batch_number' => 'B-001', 'expired_date' => '2028-01-01',
                        'quantity' => 100, 'cost_price' => 600, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $this->assertSame(1, DB::connection('product_tenant')->table('medicine_batches')->where('batch_number', 'B-001')->count());
                }
            } finally {
                $ptDb->restore();
            }

            // DB company retail tidak boleh punya tabel domain produk vertikal & tidak ada data tadi.
            $tenantDb = app(TenantDatabaseManager::class);
            $tenantDb->useTenant($tenant->fresh());
            try {
                $this->assertFalse(DB::connection('tenant')->getSchemaBuilder()->hasTable($case['domain_table']));
            } finally {
                $tenantDb->restoreCentral();
            }

            $this->assertTrue(app(\App\Services\Saas\ProductTenantProvisioner::class)->healthCheck($pt->fresh()));
        }

        $this->assertCount(4, $productDbs);

        // Empat ProductSubscription trial terpisah; tiap tenant juga punya ProductTenant
        // legacy pos-retail dari provisioning company + 4 ProductTenant vertikal terisolasi.
        $this->assertSame(4, ProductSubscription::where('status', 'trial')->count());
        $this->assertSame(4, ProductTenant::whereHas('product', fn ($q) => $q->where('slug', '!=', 'pos-retail'))->count());
        $this->assertSame(4, ProductTenant::whereHas('product', fn ($q) => $q->where('slug', 'pos-retail'))->count());
        $this->assertSame(8, ProductTenant::count());
        $this->assertTrue(SaasAuditLog::where('action', 'tenant.product_provisioned')->count() >= 4);
    }

    public function test_provisioning_failure_does_not_break_registration_and_is_audited(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        config(['saas.product_adapters.pos-bengkel.migrations_path' => null]);

        $this->post('/daftar', [
            'company_name' => 'Bengkel Gagal Provision', 'slug' => 'bengkel_gagal_prov',
            'owner_name' => 'Owner Gagal', 'owner_email' => 'owner_gagal@vertical.test',
            'password' => 'rahasia12345', 'plan_slug' => 'starter',
            'product_slug' => 'pos-bengkel', 'billing_cycle' => 'monthly',
        ])->assertOk();

        $tenant = Tenant::where('slug', 'bengkel_gagal_prov')->firstOrFail();
        // Registrasi & subscription tetap tersimpan meski provisioning adapter belum tersedia.
        $this->assertSame(1, ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-bengkel')->count());
        $this->assertSame(0, ProductTenant::where('tenant_id', $tenant->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-bengkel'))->count());
        $this->assertTrue(SaasAuditLog::where('tenant_id', $tenant->getKey())->where('action', 'tenant.product_provisioning_failed')->exists());
    }
}
