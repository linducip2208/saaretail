<?php

namespace Tests\Feature;

use App\Mail\OrderReceiptMail;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * PRD 3.1.5 (struk via email, PDF) + 3.4.4 (aging hutang supplier).
 */
class RetailCommsFinanceTest extends TestCase
{
    use RefreshDatabase;

    private function cashierContext(string $code = 'A1'): array
    {
        $outlet = Outlet::create(['name' => 'Outlet '.$code, 'code' => $code, 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai '.$code, 'code' => 'CASH-'.$code, 'active' => true]);
        $product = Product::create([
            'name' => 'Kopi', 'slug' => 'kopi-'.uniqid(),
            'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 3000, 'selling_price' => 5000,
            'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id,
        ]);

        return compact('outlet', 'user', 'pm', 'product');
    }

    private function checkoutOrder(array $c, int $qty = 1): Order
    {
        return app(CheckoutService::class)->checkout([
            'outlet_id' => $c['outlet']->id,
            'items' => [[
                'product_id' => $c['product']->id, 'product_variant_id' => null,
                'quantity' => $qty, 'discount_percent' => 0,
                'serial_numbers' => [], 'notes' => 'Less sugar',
            ]],
            'payments' => [['payment_method_id' => $c['pm']->id, 'amount' => 5000 * $qty]],
            'use_tax' => false,
        ], $c['user']->id);
    }

    public function test_email_receipt_sent_with_pdf(): void
    {
        Mail::fake();
        $c = $this->cashierContext();
        $order = $this->checkoutOrder($c);

        $this->actingAs($c['user'])
            ->postJson('/api/v1/orders/'.$order->id.'/email-receipt', ['email' => 'cust@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Struk dikirim ke cust@example.com.');

        Mail::assertSent(OrderReceiptMail::class, function ($mail) {
            if (! $mail->hasTo('cust@example.com')) {
                return false;
            }
            $files = $mail->attachments();
            return count($files) === 1
                && ($files[0]->as ?? null) === 'struk-'.$mail->order->order_number.'.pdf';
        });
    }

    public function test_daily_report_email_uses_branded_html_template_with_attachment(): void
    {
        Mail::fake();
        $tmp = tempnam(sys_get_temp_dir(), 'daily_');
        file_put_contents($tmp, 'xlsx-dummy');
        $mail = new \App\Mail\DailyReportMail(
            ['date' => '2026-12-20', 'trx' => 12, 'omzet' => 1500000, 'diskon' => 50000, 'overduePayables' => 2, 'lowStock' => 4],
            'Semua Outlet', 'Toko Maju', ['Top 3: Kopi (10)'], $tmp,
        );
        Mail::to('owner@toko.test')->send($mail);

        Mail::assertSent(\App\Mail\DailyReportMail::class, function ($sent) {
            $html = $sent->render();
            $files = $sent->attachments();
            return $sent->hasTo('owner@toko.test')
                && str_contains($html, 'Laporan Harian 2026-12-20')
                && str_contains($html, 'Toko Maju')
                && str_contains($html, 'Rp 1.500.000')
                && count($files) === 1;
        });
        @unlink($tmp);
    }

    public function test_email_receipt_forbidden_for_foreign_outlet(): void
    {
        Mail::fake();
        $a = $this->cashierContext('A1');
        $b = $this->cashierContext('B1');
        $orderB = $this->checkoutOrder($b);

        $this->actingAs($a['user'])
            ->postJson('/api/v1/orders/'.$orderB->id.'/email-receipt', ['email' => 'x@example.com'])
            ->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_email_receipt_validates_email(): void
    {
        $c = $this->cashierContext();
        $order = $this->checkoutOrder($c);

        $this->actingAs($c['user'])
            ->postJson('/api/v1/orders/'.$order->id.'/email-receipt', ['email' => 'bukan-email'])
            ->assertStatus(422);
    }

    public function test_aging_buckets(): void
    {
        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner@aging.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
        $supplier = Supplier::create(['name' => 'PT Pangan', 'active' => true]);
        $mk = fn (?string $due, float $total, float $paid = 0, string $status = 'unpaid') => SupplierPayable::create([
            'supplier_id' => $supplier->id, 'invoice_number' => 'INV-'.uniqid(),
            'total_amount' => $total, 'paid_amount' => $paid,
            'due_date' => $due, 'status' => $status,
        ]);
        $mk(now()->subDays(10)->toDateString(), 100000);                    // d0_30
        $mk(now()->subDays(45)->toDateString(), 200000, 50000, 'partial');   // d31_60 sisa 150rb
        $mk(now()->subDays(100)->toDateString(), 300000);                   // over_90
        $mk(now()->addDays(10)->toDateString(), 400000);                    // current
        $mk(now()->subDays(200)->toDateString(), 500000, 500000, 'paid');   // dikecualikan

        $res = $this->actingAs($owner)->getJson('/api/v1/supplier-payables/aging')->assertOk();

        $this->assertSame(1, $res->json('data.d0_30.count'));
        $this->assertEquals(100000, $res->json('data.d0_30.amount'));
        $this->assertSame(1, $res->json('data.d31_60.count'));
        $this->assertEquals(150000, $res->json('data.d31_60.amount'));
        $this->assertSame(1, $res->json('data.over_90.count'));
        $this->assertEquals(300000, $res->json('data.over_90.amount'));
        $this->assertSame(1, $res->json('data.current.count'));
        $this->assertEquals(400000, $res->json('data.current.amount'));
        $this->assertSame(0, $res->json('data.d61_90.count'));
        $this->assertEquals(950000, $res->json('meta.total_outstanding'));
    }

    public function test_aging_scoped_to_cashier_outlet(): void
    {
        $a = $this->cashierContext('A1');
        $b = $this->cashierContext('B1');
        // Kasir A diberi hak lihat pembelian, tetap terbatas outletnya.
        $perm = \App\Models\Permission::create(['name' => 'Lihat Pembelian', 'slug' => 'view-pembelian', 'group' => 'pembelian']);
        $role = \App\Models\Role::create(['name' => 'Pembeli', 'slug' => 'pembeli']);
        $role->permissions()->attach($perm->getKey());
        $a['user']->roles()->attach($role->getKey());
        $supplier = Supplier::create(['name' => 'PT Pangan', 'active' => true]);
        $poA = PurchaseOrder::create([
            'po_number' => 'PO-A-'.uniqid(), 'supplier_id' => $supplier->id,
            'outlet_id' => $a['outlet']->id, 'user_id' => $a['user']->id,
            'total_amount' => 100000, 'status' => 'received',
        ]);
        $poB = PurchaseOrder::create([
            'po_number' => 'PO-B-'.uniqid(), 'supplier_id' => $supplier->id,
            'outlet_id' => $b['outlet']->id, 'user_id' => $b['user']->id,
            'total_amount' => 700000, 'status' => 'received',
        ]);
        SupplierPayable::create([
            'supplier_id' => $supplier->id, 'purchase_order_id' => $poA->id,
            'invoice_number' => 'INV-A', 'total_amount' => 100000,
            'paid_amount' => 0, 'due_date' => now()->subDays(5)->toDateString(), 'status' => 'unpaid',
        ]);
        SupplierPayable::create([
            'supplier_id' => $supplier->id, 'purchase_order_id' => $poB->id,
            'invoice_number' => 'INV-B', 'total_amount' => 700000,
            'paid_amount' => 0, 'due_date' => now()->subDays(5)->toDateString(), 'status' => 'unpaid',
        ]);

        $res = $this->actingAs($a['user'])->getJson('/api/v1/supplier-payables/aging')->assertOk();
        $this->assertEquals(100000, $res->json('meta.total_outstanding'));
    }
}
