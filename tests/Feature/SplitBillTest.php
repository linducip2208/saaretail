<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SplitBillTest extends TestCase
{
    use RefreshDatabase;

    protected function makeContext(): array
    {
        $outlet = Outlet::create(['name' => 'Outlet Split', 'code' => 'SPL1', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Kopi Susu',
            'slug' => 'kopi-susu-split-'.uniqid(),
            'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 10000,
            'selling_price' => 15000,
            'current_stock' => 10,
            'active' => true,
            'outlet_id' => $outlet->id,
        ]);

        return compact('outlet', 'user', 'pm', 'product');
    }

    protected function checkout4(CheckoutService $svc, $outlet, $user, $pm, $product): Order
    {
        return $svc->checkout([
            'outlet_id' => $outlet->id,
            'items' => [[
                'product_id' => $product->id,
                'product_variant_id' => null,
                'quantity' => 4,
                'discount_percent' => 10,
                'serial_numbers' => [],
            ]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 54000]],
            'use_tax' => false,
        ], $user->id);
    }

    public function test_split_mengurangi_induk_tanpa_double_count(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->makeContext();
        $svc = app(CheckoutService::class);
        $order = $this->checkout4($svc, $outlet, $user, $pm, $product);

        // 4 × 15000 = 60000, diskon 10% = 6000, total 54000 (lunas).
        $this->assertEquals(54000, (float) $order->total_amount);
        $this->assertEquals(6, (int) $product->fresh()->current_stock);

        $itemId = $order->orderItems->first()->id;
        $child = $svc->splitBill($order, [['order_item_id' => $itemId, 'quantity' => 1]], $user->id);

        $parent = $order->fresh('orderItems');
        $child = $child->fresh('orderItems');

        // Taut audit.
        $this->assertEquals($order->id, (int) $child->parent_order_id);

        // Anak: 1 pcs → subtotal 15000, diskon pro-rata 1500, total 13500.
        $this->assertEquals(15000, (float) $child->subtotal);
        $this->assertEquals(1500, (float) $child->discount_amount);
        $this->assertEquals(13500, (float) $child->total_amount);

        // Induk berkurang eksak: total lama − total anak.
        $this->assertEquals(40500, (float) $parent->total_amount);
        $this->assertEquals(45000, (float) $parent->subtotal);
        $this->assertEquals(4500, (float) $parent->discount_amount);
        $this->assertEquals(3, (int) $parent->orderItems->first()->quantity);

        // Pendapatan tidak double: induk baru + anak = total semula.
        $this->assertEquals(54000, (float) $parent->total_amount + (float) $child->total_amount);
        $this->assertEquals(54000, (float) Order::where('order_status', 'completed')->sum('total_amount'));

        // Induk tetap lunas (sudah bayar 54000 ≥ 40500), anak pending.
        $this->assertSame('paid', $parent->payment_status);
        $this->assertEquals(0, (float) $parent->remaining_amount);
        $this->assertSame('pending', $child->payment_status);

        // Stok tidak berubah karena split (sudah dipotong saat checkout).
        $this->assertEquals(6, (int) $product->fresh()->current_stock);
    }

    public function test_split_jurnal_seimbang_dan_netral(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->makeContext();
        $svc = app(CheckoutService::class);
        $order = $this->checkout4($svc, $outlet, $user, $pm, $product);
        $itemId = $order->orderItems->first()->id;

        $svc->splitBill($order, [['order_item_id' => $itemId, 'quantity' => 1]], $user->id);

        // Semua jurnal seimbang debit = kredit.
        foreach (JournalEntry::with('items')->get() as $je) {
            $this->assertEquals(
                (float) $je->items->sum('debit'),
                (float) $je->items->sum('credit'),
                "Jurnal #{$je->journal_number} tidak seimbang"
            );
        }

        // Jurnal penyeimbang split ada dan idempoten (satu baris per anak).
        $this->assertEquals(1, JournalEntry::where('reference_type', 'order_split')->count());

        // Pendapatan bersih ledger = total semula (54000 kredit − 0).
        $net = (float) DB::table('journal_entry_items')
            ->join('accounts', 'accounts.id', '=', 'journal_entry_items.account_id')
            ->where('accounts.code', '4-1000')
            ->selectRaw('SUM(credit) - SUM(debit) as net')
            ->value('net');
        $this->assertEquals(54000, $net);
    }

    public function test_split_item_order_lain_ditolak(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->makeContext();
        $svc = app(CheckoutService::class);
        $orderA = $this->checkout4($svc, $outlet, $user, $pm, $product);
        $orderB = $svc->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
            'use_tax' => false,
        ], $user->id);

        $this->expectException(ValidationException::class);
        $svc->splitBill($orderA, [['order_item_id' => $orderB->orderItems->first()->id, 'quantity' => 1]], $user->id);
    }

    public function test_split_seluruh_item_mengosongkan_induk(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->makeContext();
        $svc = app(CheckoutService::class);
        $order = $this->checkout4($svc, $outlet, $user, $pm, $product);
        $itemId = $order->orderItems->first()->id;

        $child = $svc->splitBill($order, [['order_item_id' => $itemId, 'quantity' => 4]], $user->id);

        $parent = $order->fresh('orderItems');
        $this->assertCount(0, $parent->orderItems);
        $this->assertEquals(0, (float) $parent->total_amount);
        $this->assertEquals(54000, (float) $child->fresh()->total_amount);
        $this->assertEquals(54000, (float) Order::where('order_status', 'completed')->sum('total_amount'));
    }
}
