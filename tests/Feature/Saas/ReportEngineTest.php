<?php

namespace Tests\Feature\Saas;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\ReportExport;
use App\Models\Saas\ReportRun;
use App\Models\Saas\ReportSchedule;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\StockBalance;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Saas\InventoryService;
use App\Services\Saas\ReportCatalogService;
use App\Services\Saas\StockTransferService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportEngineTest extends SaasTestCase
{
    private function owner(string $slug, string $email = 'owner@report.test'): Tenant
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
        if (! GlobalUser::where('email', $email)->exists()) {
            GlobalUser::create(['name' => 'Owner', 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        }
        $global = GlobalUser::where('email', $email)->firstOrFail();
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
            ['role' => 'owner', 'active' => true, 'accepted_at' => now()]
        );

        return $tenant;
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_report_catalog_covers_platform_company_inventory_and_product_planned(): void
    {
        $this->makeTenant('toko_cat');
        $this->owner('toko_cat', 'cat@report.test');
        $login = $this->postJson('/api/v1/login', ['email' => 'cat@report.test', 'password' => 'password'])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('token'), 'X-Tenant-Slug' => 'toko_cat'];

        $res = $this->withHeaders($headers)->getJson('/api/core/v1/reports/catalog')->assertOk();
        $items = collect($res->json('data'));
        $this->assertGreaterThan(60, $items->count());
        $this->assertSame('available', $items->firstWhere('report_key', 'stock_balance')['status']);
        $this->assertSame('company', $items->firstWhere('report_key', 'stock_balance')['scope']);
        $this->assertSame('inventory', $items->firstWhere('report_key', 'stock_balance')['category']);
        $this->assertSame('platform', $items->firstWhere('report_key', 'executive')['scope']);
        $this->assertSame('planned', $items->firstWhere('report_key', 'resto_food_cost')['status']);
        $this->assertSame('pos-resto', $items->firstWhere('report_key', 'resto_food_cost')['product_slug']);
        foreach (['pos-retail', 'pos-resto', 'pos-bengkel', 'pos-laundry', 'pos-apotek'] as $slug) {
            $this->assertTrue($items->where('product_slug', $slug)->where('scope', 'product')->isNotEmpty(), $slug);
        }

        // Platform admin page menampilkan katalog.
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/reports')->assertOk()
            ->assertSee('Report Engine', false)->assertSee('executive', false)->assertSee('Food Cost Report', false);
    }

    public function test_async_export_schedule_download_and_isolation(): void
    {
        Storage::fake('local');
        $tenantA = $this->makeTenant('toko_rep_a');
        $tenantB = $this->makeTenant('toko_rep_b');
        $this->owner('toko_rep_a', 'a@report.test');
        $this->owner('toko_rep_b', 'b@report.test');

        // Siapkan stok untuk laporan inventory.
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenantA->fresh());
        try {
            $outlet = Outlet::firstOrFail();
            $warehouse = Warehouse::create(['outlet_id' => $outlet->getKey(), 'name' => 'Gudang Laporan', 'code' => 'WH-REP', 'type' => 'warehouse', 'active' => true]);
            $product = Product::create(['name' => 'Produk Laporan', 'selling_price' => 15000, 'cost_price' => 10000, 'current_stock' => 0, 'active' => true]);
            app(InventoryService::class)->recordIn($product->getKey(), $outlet->getKey(), 7, [
                'warehouse_id' => $warehouse->getKey(), 'movement_type' => 'opening_balance',
                'batch_number' => 'BATCH-EXP', 'expired_date' => now()->subDay()->toDateString(),
            ]);
        } finally {
            $db->restoreCentral();
        }

        $this->loginTenant('toko_rep_a', 'a@report.test');
        $this->get('/app/workspace/reports')->assertOk()
            ->assertSee('Katalog Laporan Per Kategori', false)->assertSee('stock_balance', false);

        $this->get('/app/workspace/reports/stock_balance')->assertOk()
            ->assertSee('Produk Laporan', false)->assertSee('7', false);
        $this->assertTrue(ReportRun::where('report_key', 'stock_balance')->where('status', 'success')->exists());

        // Async export CSV (queue sync di test) + download berotorisasi.
        $this->post(route('workspace.reports.export', 'stock_balance'), ['format' => 'csv'])->assertSessionHas('success');
        $export = ReportExport::where('tenant_id', $tenantA->getKey())->where('report_key', 'stock_balance')->latest('id')->firstOrFail();
        $this->assertSame('completed', $export->status);
        $this->assertSame(100, (int) $export->progress);
        $this->assertSame(1, (int) $export->row_count);
        $this->assertTrue(Storage::disk('local')->exists($export->file_path));
        $this->assertStringContainsString('Produk Laporan', Storage::disk('local')->get($export->file_path));
        $this->assertStringContainsString("\xEF\xBB\xBF", Storage::disk('local')->get($export->file_path));
        $this->get(route('workspace.reports.export.download', $export->getKey()))->assertOk();

        // Company B tidak boleh mengunduh export company A.
        $this->post('/logout');
        $this->loginTenant('toko_rep_b', 'b@report.test');
        $this->get(route('workspace.reports.export.download', $export->getKey()))->assertNotFound();

        // Schedule laporan company A → command membuat export (schedule_id) & audit.
        $this->post('/logout');
        $this->loginTenant('toko_rep_a', 'a@report.test');
        $this->post(route('workspace.reports.schedule', 'stock_balance'), ['format' => 'csv', 'frequency' => 'daily'])->assertSessionHas('success');
        $schedule = ReportSchedule::where('tenant_id', $tenantA->getKey())->latest('id')->firstOrFail();
        $schedule->update(['next_run_at' => now()->subMinute()]);
        $this->artisan('saas:reports:run-scheduled')->assertSuccessful();
        $this->assertNotNull($schedule->fresh()->last_run_at);
        $this->assertTrue($schedule->fresh()->next_run_at->isFuture());
        $this->assertTrue(ReportExport::where('schedule_id', $schedule->getKey())->where('status', 'completed')->exists());
        $this->assertTrue(SaasAuditLog::where('action', 'report.schedule_run')->exists());

        // Platform admin page + async export route (server queue) valid.
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->post(route('saas.reports.export', 'executive'), ['format' => 'csv'])->assertSessionHas('success');
        $platformExport = ReportExport::where('scope', 'platform')->latest('id')->firstOrFail();
        $this->assertSame('completed', $platformExport->status);
        $this->actingAs($super, 'saas')->get(route('saas.reports.export.download', $platformExport->getKey()))->assertOk();
    }

    public function test_inventory_reports_reconcile_with_ledger_and_scope(): void
    {
        $tenant = $this->makeTenant('toko_invrep');
        $this->owner('toko_invrep', 'invrep@report.test');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $branchA = Outlet::firstOrFail();
            $branchB = Outlet::create(['name' => 'Cabang B', 'code' => 'RPTB', 'active' => true]);
            $whA = Warehouse::create(['outlet_id' => $branchA->getKey(), 'name' => 'Gudang A', 'code' => 'RPA', 'type' => 'warehouse', 'active' => true]);
            $whB = Warehouse::create(['outlet_id' => $branchB->getKey(), 'name' => 'Gudang B', 'code' => 'RPB', 'type' => 'warehouse', 'active' => true]);
            $user = User::where('email', 'invrep@report.test')->firstOrFail();
            $product = Product::create(['name' => 'Gula 1kg', 'selling_price' => 18000, 'cost_price' => 15000, 'current_stock' => 0, 'active' => true]);
            $inv = app(InventoryService::class);
            $inv->recordIn($product->getKey(), $branchA->getKey(), 100, ['warehouse_id' => $whA->getKey(), 'movement_type' => 'opening_balance', 'batch_number' => 'B1', 'expired_date' => now()->subDay()->toDateString()]);
            $inv->recordIn($product->getKey(), $branchB->getKey(), 50, ['warehouse_id' => $whB->getKey(), 'movement_type' => 'opening_balance']);
            $inv->recordOut($product->getKey(), $branchA->getKey(), 30, ['warehouse_id' => $whA->getKey(), 'movement_type' => 'sales_issue']);
            $trf = app(StockTransferService::class)->createDraft($branchA->getKey(), $branchB->getKey(), [['product_id' => $product->getKey(), 'quantity' => 20]], $user->getKey(), ['from_warehouse_id' => $whA->getKey(), 'to_warehouse_id' => $whB->getKey()]);
            $trf = app(StockTransferService::class)->request($trf, $user->getKey());
            $trf = app(StockTransferService::class)->approve($trf, $user->getKey());
            $trf = app(StockTransferService::class)->ship($trf, $user->getKey());
            $trf = app(StockTransferService::class)->receive($trf, $user->getKey());
            app(StockTransferService::class)->complete($trf, $user->getKey());
        } finally {
            $db->restoreCentral();
        }

        $this->loginTenant('toko_invrep', 'invrep@report.test');
        $today = now()->toDateString();
        $q = 'from='.now()->startOfMonth()->toDateString().'&to='.$today;
        foreach (['stock_balance', 'stock_card', 'stock_movement', 'stock_transfer', 'stock_adjustment', 'stock_opname',
            'low_stock', 'stock_valuation', 'expired_stock', 'batch_report', 'warehouse_report', 'branch_stock_comparison'] as $key) {
            $this->get('/app/workspace/reports/'.$key.'?'.$q)->assertOk();
        }
        $this->get('/app/workspace/reports/stock_balance?'.$q)->assertOk()
            ->assertSee('Stock Balance Report', false)->assertSee('Gula 1kg', false);
        $this->get('/app/workspace/reports/stock_valuation?'.$q)->assertOk()
            ->assertSee('Stock Valuation Report', false)->assertSee('Gula 1kg', false);
        $this->get('/app/workspace/reports/stock_transfer?'.$q)->assertOk()
            ->assertSee($trf->transfer_number, false)->assertSee('completed', false);
        $this->get('/app/workspace/reports/expired_stock?'.$q)->assertOk()
            ->assertSee('B1', false)->assertSee('Gula 1kg', false);

        // Rekonsiliasi langsung ledger vs laporan valuation.
        $db->useTenant($tenant->fresh());
        try {
            $totalQty = (float) StockBalance::sum('quantity');
            $this->assertSame(120.0, $totalQty);
            $this->assertSame(120.0, app(InventoryService::class)->companyStock($product->getKey()));
            $valuation = app(\App\Services\Saas\InventoryReportService::class)->valuation(null);
            $sumQty = array_sum(array_column($valuation['rows'], 3));
            $sumValue = array_sum(array_column($valuation['rows'], 5));
            $this->assertSame(120.0, (float) $sumQty);
            $this->assertSame(1800000.0, (float) $sumValue);
            $this->assertCount(2, $valuation['rows']);
        } finally {
            $db->restoreCentral();
        }
    }
}
