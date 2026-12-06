<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PRD 3.1.2 (catatan per item) + 3.2.1 (gambar per varian).
 * Kolom aditif-nullable: instalasi lama & Flutter lama tetap jalan
 * (field absen = null, kontrak lama utuh).
 */
class RetailPrdGapTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $outlet = Outlet::create(['name' => 'A', 'code' => 'A1', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Kopi Susu',
            'slug' => 'kopi-'.uniqid(),
            'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 3000,
            'selling_price' => 5000,
            'current_stock' => 50,
            'active' => true,
            'outlet_id' => $outlet->id,
        ]);

        return compact('outlet', 'user', 'pm', 'product');
    }

    public function test_item_notes_roundtrip_api(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $res = $this->actingAs($user)->postJson('/api/v1/orders', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'notes' => 'Less sugar, es sedikit']],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
        ]);
        $res->assertCreated();
        $this->assertSame('Less sugar, es sedikit', $res->json('data.items.0.notes'));
        $this->assertDatabaseHas('order_items', ['order_id' => $res->json('data.id'), 'notes' => 'Less sugar, es sedikit']);
    }

    public function test_item_notes_sync_batch(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $uuid = 'batch-note-'.uniqid();
        $res = $this->actingAs($user)->postJson('/api/v1/orders/sync-batch', [
            'orders' => [[
                'client_uuid' => $uuid,
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $product->id, 'quantity' => 2, 'notes' => 'Pedas level 3']],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
            ]],
        ]);
        $res->assertOk();
        $this->assertSame('created', $res->json('data.0.status'));
        $order = Order::where('client_uuid', $uuid)->firstOrFail();
        $this->assertSame('Pedas level 3', $order->orderItems->first()->notes);
    }

    public function test_item_notes_carried_to_split_child(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->ctx();
        $svc = app(CheckoutService::class);
        $order = $svc->checkout([
            'outlet_id' => $outlet->id,
            'items' => [[
                'product_id' => $product->id, 'product_variant_id' => null,
                'quantity' => 2, 'discount_percent' => 0, 'serial_numbers' => [],
                'notes' => 'Bungkus kado',
            ]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
            'use_tax' => false,
        ], $user->id);

        $child = $svc->splitBill($order, [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]], $user->id);
        $this->assertSame('Bungkus kado', $child->orderItems->first()->notes);
    }

    public function test_item_notes_validation_rejects_too_long(): void
    {
        ['outlet' => $outlet, 'user' => $user, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $this->actingAs($user)->postJson('/api/v1/orders', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'notes' => str_repeat('x', 501)]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
        ])->assertStatus(422);
    }

    public function test_variant_image_upload_web(): void
    {
        Storage::fake('public');
        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner@variant.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
        $outlet = Outlet::create(['name' => 'A', 'code' => 'A1', 'active' => true]);
        $product = Product::create([
            'name' => 'Kaos', 'slug' => 'kaos-'.uniqid(),
            'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 20000, 'selling_price' => 50000,
            'current_stock' => 10, 'active' => true, 'outlet_id' => $outlet->id,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id, 'name' => 'Merah',
            'cost_price' => 20000, 'selling_price' => 50000, 'current_stock' => 5,
        ]);

        $this->actingAs($owner)->put(route('promo.variants.update', $variant), [
            'product_id' => $product->id,
            'name' => 'Merah',
            'selling_price' => 50000,
            'current_stock' => 5,
            'image' => UploadedFile::fake()->image('merah.png', 100, 100),
        ])->assertRedirect();

        $stored = (string) $variant->fresh()->image;
        $this->assertStringStartsWith('products/variants/', $stored);
        $this->assertStringEndsWith('.png', $stored);
        Storage::disk('public')->assertExists($stored);

        // API produk menyertakan gambar varian (kontrak aditif, kompatibel).
        $res = $this->actingAs($owner)->getJson('/api/v1/products/'.$product->id);
        $res->assertOk();
        $this->assertSame($stored, $res->json('data.variants.0.image'));
    }
}
