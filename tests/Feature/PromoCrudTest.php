<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\CustomerGroup;
use App\Models\DiscountTemplate;
use App\Models\GiftCard;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Models\VolumePricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoCrudTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@prm.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/promo/discounts/baru')->assertRedirect('/login');
        $this->get('/app/promo/coupons/baru')->assertRedirect('/login');
        $this->get('/app/promo/bundles/baru')->assertRedirect('/login');
    }

    public function test_crud_diskon(): void
    {
        $this->actingAs($this->owner());
        $payload = ['name' => 'Promo Akhir Tahun', 'type' => 'percent', 'value' => 10, 'min_purchase' => 50000];

        $this->post('/app/promo/discounts', $payload)->assertRedirect('/app/discounts');
        $d = DiscountTemplate::firstOrFail();

        $this->put("/app/promo/discounts/{$d->id}", array_merge($payload, ['value' => 15]))->assertRedirect('/app/discounts');
        $this->assertSame(15.0, (float) $d->fresh()->value);

        $this->delete("/app/promo/discounts/{$d->id}")->assertRedirect('/app/discounts');
        $this->assertSame(0, DiscountTemplate::count());
    }

    public function test_crud_volume(): void
    {
        $this->actingAs($this->owner());
        $p = Product::create(['name' => 'Gula', 'selling_price' => 18000, 'active' => true]);
        $g = CustomerGroup::create(['name' => 'Reseller', 'discount_percent' => 5]);
        $payload = ['product_id' => $p->id, 'customer_group_id' => $g->id, 'min_qty' => 10, 'unit_price' => 16000];

        $this->post('/app/promo/volumes', $payload)->assertRedirect('/app/discounts');
        $v = VolumePricing::firstOrFail();

        $this->put("/app/promo/volumes/{$v->id}", array_merge($payload, ['min_qty' => 20]))->assertRedirect('/app/discounts');
        $this->assertSame(20, $v->fresh()->min_qty);

        $this->delete("/app/promo/volumes/{$v->id}")->assertRedirect('/app/discounts');
        $this->assertSame(0, VolumePricing::count());
    }

    public function test_crud_kupon_dan_guard_pakai(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $order = \App\Models\Order::create(['outlet_id' => $o->id, 'user_id' => $owner->id, 'order_number' => 'ORD-KPN', 'total_amount' => 10000]);
        $payload = ['code' => 'HEMAT10', 'type' => 'nominal', 'value' => 10000, 'max_usage' => 100, 'status' => 'active', 'valid_from' => now()->format('Y-m-d'), 'valid_until' => now()->addMonths(3)->format('Y-m-d')];

        $this->post('/app/promo/coupons', $payload)->assertRedirect('/app/coupons');
        $c = GiftCard::where('code', 'HEMAT10')->firstOrFail();
        $this->assertSame('active', $c->status);

        $this->put("/app/promo/coupons/{$c->id}", array_merge($payload, ['max_usage' => 50]))->assertRedirect('/app/coupons');
        $this->assertSame(50, $c->fresh()->max_usage);

        $c->usages()->create(['order_id' => $order->id, 'amount_used' => 10000]);
        $this->delete("/app/promo/coupons/{$c->id}")->assertStatus(422);
        $this->assertNotNull($c->fresh());
    }

    public function test_crud_bundling(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $p1 = Product::create(['name' => 'Kopi', 'selling_price' => 20000, 'active' => true]);
        $p2 = Product::create(['name' => 'Gula', 'selling_price' => 18000, 'active' => true]);

        $this->post('/app/promo/bundles', [
            'name' => 'Paket Ngopi', 'outlet_id' => $o->id, 'bundle_price' => 30000,
            'items' => [
                ['product_id' => $p1->id, 'quantity' => 1],
                ['product_id' => $p2->id, 'quantity' => 1],
            ],
        ])->assertRedirect('/app/promotions');

        $b = Bundle::firstOrFail();
        $this->assertSame(2, $b->items()->count());

        $this->delete("/app/promo/bundles/{$b->id}")->assertRedirect('/app/promotions');
        $this->assertSame(0, Bundle::count());
    }
}
