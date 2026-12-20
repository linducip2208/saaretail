<?php

namespace Tests\Feature\Saas;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product as TenantProduct;
use App\Services\CheckoutService;
use App\Services\Saas\FinancialReportService;
use App\Services\Saas\TenantDatabaseManager;
use App\Models\Saas\EventInbox;
use App\Models\Saas\EventOutbox;
use App\Models\Saas\FinancialEntry;
use App\Models\Saas\Tenant;

/**
 * Konektivitas otomatis transaksi host POS Retail -> Event Bus -> ledger konsolidasi.
 */
class ProductEventConnectivityTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
    }

    public function test_pos_retail_checkout_cancel_expense_otomatis_mengirim_event_dan_masuk_laporan_konsolidasi(): void
    {
        $tenant = $this->makeTenant('toko_event');
        $db = app(TenantDatabaseManager::class);

        $orderId = null;
        $db->useTenant($tenant);
        try {
            $outlet = Outlet::create(['name' => 'Toko Pusat', 'code' => 'TP001', 'active' => true]);
            $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
            $product = TenantProduct::create([
                'name' => 'Kopi Event',
                'slug' => 'kopi-event-'.uniqid(),
                'sku' => 'EVT'.strtoupper(substr(uniqid(), -6)),
                'barcode' => '899'.random_int(1000000000, 9999999999),
                'cost_price' => 10000,
                'selling_price' => 15000,
                'current_stock' => 50,
                'min_stock' => 5,
                'max_stock' => 100,
                'active' => true,
            ]);
            $userId = (int) \Illuminate\Support\Facades\DB::connection('tenant')->table('users')->value('id');

            $order = app(CheckoutService::class)->checkout([
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $product->id, 'quantity' => 2]],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
                'use_tax' => false,
            ], $userId);
            $orderId = (int) $order->getKey();

            Expense::create([
                'outlet_id' => $outlet->id,
                'user_id' => $userId,
                'category' => 'Operasional',
                'amount' => 5000,
                'description' => 'Listrik event',
                'expense_date' => now()->toDateString(),
            ]);

            Order::withoutGlobalScopes()->findOrFail($orderId)->update(['order_status' => 'cancelled']);
        } finally {
            $db->restoreCentral();
        }

        // Event sale & payment diterima, idempoten (tidak dobel).
        $saleInbox = EventInbox::where('company_tenant_id', $tenant->getKey())
            ->where('event_type', 'sale.completed')->first();
        $this->assertNotNull($saleInbox, 'sale.completed otomatis tidak terkirim');
        $this->assertSame(1, EventInbox::where('company_tenant_id', $tenant->getKey())->where('event_type', 'sale.completed')->count());
        $this->assertEquals(30000, (float) $saleInbox->payload['gross_sales']);
        $this->assertEquals(20000, (float) $saleInbox->payload['cogs']);

        $this->assertDatabaseHas('event_inbox', [
            'company_tenant_id' => $tenant->getKey(),
            'event_type' => 'payment.received',
            'status' => 'processed',
        ], 'central');
        $this->assertDatabaseHas('event_inbox', [
            'company_tenant_id' => $tenant->getKey(),
            'event_type' => 'expense.recorded',
            'status' => 'processed',
        ], 'central');
        $this->assertDatabaseHas('event_inbox', [
            'company_tenant_id' => $tenant->getKey(),
            'event_type' => 'sale.refunded',
            'status' => 'processed',
        ], 'central');
        $this->assertDatabaseHas('event_inbox', [
            'company_tenant_id' => $tenant->getKey(),
            'event_type' => 'payment.refunded',
            'status' => 'processed',
        ], 'central');

        // Outbox webhook & ledger konsolidasi terbentuk dari event otomatis.
        $this->assertTrue(EventOutbox::where('company_tenant_id', $tenant->getKey())
            ->where('event_type', 'sale.completed')->exists());
        $this->assertTrue(FinancialEntry::where('company_tenant_id', $tenant->getKey())
            ->where('entry_type', 'gross_sales')->where('amount', 30000)->exists());
        $this->assertTrue(FinancialEntry::where('company_tenant_id', $tenant->getKey())
            ->where('entry_type', 'operating_expense')->where('amount', 5000)->exists());

        $report = app(FinancialReportService::class)->consolidated(
            Tenant::findOrFail($tenant->getKey()),
            now()->startOfMonth()->toDateString(),
            now()->toDateString(),
            'IDR'
        );
        $row = collect($report['rows'])->firstWhere('product', 'POS Retail');
        $this->assertNotNull($row, 'Baris POS Retail tidak ada di laporan konsolidasi');
        $this->assertEquals(30000, (float) $row['gross_sales']);
        $this->assertEquals(30000, (float) $row['refunds']);
        $this->assertEquals(0, (float) $row['net_sales']);
        $this->assertEquals(20000, (float) $row['cogs']);
        $this->assertEquals(5000, (float) $row['operating_expenses']);
        $this->assertEquals(0, (float) $row['cash_collected']);
    }
}
