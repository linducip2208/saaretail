<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\ProductFeatureBlueprint;
use App\Models\Saas\ProductReadinessSnapshot;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\Saas\TenantProductEntitlement;
use App\Services\Saas\EventBusService;
use App\Services\Saas\FinancialReportService;
use App\Services\Saas\ProductBlueprintService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;

class ProductBlueprintTest extends SaasTestCase
{
    private function tenantUser(string $slug, string $email): void
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'Owner', 'email' => $email, 'password' => bcrypt('password'),
                    'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
    }

    private function owner(string $slug, string $email): array
    {
        $this->tenantUser($slug, $email);
        $global = GlobalUser::create(['name' => 'Owner', 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        TenantMembership::create([
            'tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey(),
            'role' => 'owner', 'active' => true, 'accepted_at' => now(),
        ]);
        $res = $this->postJson('/api/v1/login', ['email' => $email, 'password' => 'password']);
        $res->assertOk();

        return [$tenant, $global, $res->json('token')];
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_blueprints_seed_all_five_products_with_required_features(): void
    {
        $blueprints = app(ProductBlueprintService::class)->ensureDefaults();
        $this->assertCount(5, $blueprints);

        $expected = [
            'pos-retail' => ['inventory_master', 'purchase_orders', 'pos_checkout', 'sales_returns', 'stock_opname', 'multi_outlet', 'profit_loss'],
            'pos-resto' => ['floor_plan', 'table_management', 'order_management', 'kds', 'menu_items', 'recipe_bom', 'goods_receiving', 'pos_cashier', 'revenue_recognition'],
            'pos-bengkel' => ['vehicles', 'service_orders', 'mechanic_master', 'parts_master', 'work_order_tracking', 'invoice_generation', 'service_revenue'],
            'pos-laundry' => ['order_intake', 'weight_based_pricing', 'service_catalog', 'washing', 'pickup_schedule', 'delivery', 'profit_loss'],
            'pos-apotek' => ['medicine_master', 'batch_tracking', 'fefo_picking', 'expiry_alert', 'prescription_intake', 'dispensing', 'stock_card', 'expiry_writeoff'],
        ];
        foreach ($expected as $slug => $features) {
            $product = Product::where('slug', $slug)->firstOrFail();
            $service = app(ProductBlueprintService::class);
            $payload = $service->publicPayload($product);
            $this->assertTrue($payload['readiness']['blueprint_complete'], $slug);
            $this->assertSame(100, $payload['readiness']['platform_score'], $slug);
            $this->assertSame('blueprint_complete', $payload['readiness']['platform_status'], $slug);
            $this->assertSame(0, $payload['readiness']['implementation_score'], $slug);
            $this->assertSame('not_verified', $payload['readiness']['implementation_status'], $slug);
            $this->assertNotEmpty($payload['workflows']);
            $this->assertNotEmpty($payload['accounting_areas']);
            $this->assertNotEmpty($payload['event_contracts']);
            $keys = collect($payload['features'])->pluck('feature_key')->all();
            foreach ($features as $feature) {
                $this->assertContains($feature, $keys, $slug.' missing '.$feature);
            }
        }
        // Seluruh event contract produk terdaftar di event bus.
        foreach (ProductBlueprintService::defaults() as $slug => $data) {
            foreach ($data['event_contracts'] as $event) {
                $this->assertContains($event, EventBusService::SUPPORTED_EVENTS, $slug.' event '.$event);
            }
        }
        // Seed ulang idempoten.
        $countBefore = ProductFeatureBlueprint::count();
        app(ProductBlueprintService::class)->ensureDefaults();
        $this->assertSame($countBefore, ProductFeatureBlueprint::count());
    }

    public function test_admin_blueprint_pages_and_feature_evidence_rules(): void
    {
        $super = $this->makeSuperadmin();
        app(ProductBlueprintService::class)->ensureDefaults();
        $retail = Product::where('slug', 'pos-retail')->firstOrFail();

        $this->actingAs($super, 'saas')->get('/saas/product-blueprints')->assertOk()
            ->assertSee('Product Domain Blueprint', false)->assertSee('POS RestO', false)->assertSee('POS Apotek', false);
        $this->actingAs($super, 'saas')->get(route('saas.product-blueprints.show', $retail->getKey()))->assertOk()
            ->assertSee('Inventory', false)->assertSee('Workflows', false)->assertSee('Financial Reports', false);

        // verified tanpa bukti ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.product-blueprints.feature.update', [$retail->getKey(), 'pos_checkout']), [
            'status' => 'verified', 'evidence' => '',
        ])->assertSessionHasErrors('evidence');
        $this->assertSame('contracted', ProductFeatureBlueprint::where('product_id', $retail->getKey())->where('feature_key', 'pos_checkout')->value('status'));

        // verified dengan bukti diterima + audit.
        $this->actingAs($super, 'saas')->post(route('saas.product-blueprints.feature.update', [$retail->getKey(), 'pos_checkout']), [
            'status' => 'verified', 'evidence' => 'tests/Feature/Retail/CheckoutTest.php: test_checkout_ok',
        ])->assertSessionHas('success');
        $feature = ProductFeatureBlueprint::where('product_id', $retail->getKey())->where('feature_key', 'pos_checkout')->firstOrFail();
        $this->assertSame('verified', $feature->status);
        $this->assertStringContainsString('CheckoutTest', $feature->evidence);

        // status invalid ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.product-blueprints.feature.update', [$retail->getKey(), 'pos_checkout']), [
            'status' => 'done', 'evidence' => 'x',
        ])->assertSessionHasErrors('status');

        $readiness = app(ProductBlueprintService::class)->readiness($retail);
        $this->assertSame(1, $readiness['evidence_verified']);
        $this->assertGreaterThan(0, $readiness['implementation_score']);

        $this->actingAs($super, 'saas')->post(route('saas.product-blueprints.snapshot', $retail->getKey()))->assertSessionHas('success');
        $this->assertSame(1, ProductReadinessSnapshot::where('product_id', $retail->getKey())->count());
        $this->assertTrue(SaasAuditLog::where('action', 'product_blueprint.feature_updated')->exists());
    }

    public function test_blueprint_rbac_requires_products_permission(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true])->assertSuccessful();
        $viewerRole = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'bpviewer@test.local', 'password' => 'password123',
            'saas_role_id' => $viewerRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->get('/saas/product-blueprints')->assertOk();
        $this->actingAs($viewer, 'saas')->post('/saas/product-blueprints/seed')->assertForbidden();

        $pmRole = SaasRole::where('slug', 'product_manager')->firstOrFail();
        $pm = SaasUser::create([
            'name' => 'PM', 'email' => 'bppm@test.local', 'password' => 'password123',
            'saas_role_id' => $pmRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($pm, 'saas')->post('/saas/product-blueprints/seed')->assertSessionHas('success');
    }

    public function test_workspace_and_core_api_expose_blueprints_and_domain_events_consolidate(): void
    {
        $tenant = $this->makeTenant('toko_bp');
        app(ProductRegistryService::class)->ensureDefaults();
        $plan = $tenant->activeSubscription->plan;
        $plan->update(['max_products' => 10]);
        [$tenant, $global, $token] = $this->owner('toko_bp', 'bp@toko.test');
        $this->loginTenant('toko_bp', 'bp@toko.test');

        $this->get('/app/workspace')->assertOk()->assertSee('Product Blueprint', false)->assertSee('POS Retail', false);

        $headers = ['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_bp'];
        $this->withHeaders($headers)->getJson('/api/core/v1/product-blueprints')->assertOk()
            ->assertJsonCount(5, 'data')->assertJsonFragment(['product_slug' => 'pos-retail', 'entitled' => true]);
        $this->withHeaders($headers)->getJson('/api/core/v1/product-blueprints/pos-retail')->assertOk()
            ->assertJsonPath('data.readiness.platform_score', 100);
        $this->withHeaders($headers)->getJson('/api/core/v1/product-blueprints/pos-resto')
            ->assertForbidden()->assertJsonPath('code', 'PRODUCT_NOT_ENTITLED');

        // Aktifkan 4 produk lain untuk company ini.
        $registry = app(ProductRegistryService::class);
        foreach (['pos-resto', 'pos-bengkel', 'pos-laundry', 'pos-apotek'] as $slug) {
            $registry->activate($tenant->fresh(), Product::where('slug', $slug)->firstOrFail(), 'manual');
        }
        $this->assertSame(5, TenantProductEntitlement::where('tenant_id', $tenant->getKey())->where('status', 'enabled')->count());
        $this->withHeaders($headers)->getJson('/api/core/v1/product-blueprints/pos-resto')->assertOk()
            ->assertJsonPath('data.readiness.platform_score', 100)
            ->assertJsonPath('data.entitled', true);

        // Domain event tiap produk masuk ledger konsolidasi.
        $bus = app(EventBusService::class);
        $today = now()->toDateString();
        $events = [
            'pos-retail' => ['sale.completed', 100000, 60000],
            'pos-resto' => ['resto.order.completed', 200000, 80000],
            'pos-bengkel' => ['workshop.service.invoiced', 300000, 120000],
            'pos-laundry' => ['laundry.order.completed', 400000, 150000],
            'pos-apotek' => ['pharmacy.sale.dispensed', 500000, 250000],
        ];
        $expectedGross = 0;
        foreach ($events as $slug => [$eventType, $gross, $cogs]) {
            $product = Product::where('slug', $slug)->firstOrFail();
            $pt = \App\Models\Saas\ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $product->getKey())->first();
            $ctx = [
                'company_tenant_id' => $tenant->getKey(),
                'product_tenant_id' => $pt?->getKey(),
                'product_id' => $product->getKey(),
            ];
            $bus->ingest($eventType, [
                'outlet_id' => '1', 'currency' => 'IDR', 'occurred_at' => $today,
                'gross_sales' => $gross, 'discounts' => 1000, 'cogs' => $cogs, 'cash_collected' => $gross - 1000,
            ], $ctx);
            $bus->ingest('expense.recorded', [
                'outlet_id' => '1', 'currency' => 'IDR', 'occurred_at' => $today, 'amount' => 5000,
            ], $ctx);
            $expectedGross += $gross;
        }
        $report = app(FinancialReportService::class)->consolidated($tenant->fresh(), now()->startOfMonth()->toDateString(), $today, 'IDR');
        $this->assertCount(5, $report['rows']);
        $this->assertSame('complete', $report['meta']['data_completeness']);
        $this->assertEquals($expectedGross, $report['totals']['gross_sales']);
        $names = collect($report['rows'])->pluck('product')->all();
        foreach (['POS Retail', 'POS RestO', 'POS Bengkel', 'POS Laundry', 'POS Apotek'] as $name) {
            $this->assertContains($name, $names);
        }
    }
}
