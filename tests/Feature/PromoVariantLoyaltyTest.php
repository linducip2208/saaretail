<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LoyaltyReward;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoVariantLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@pvl.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/promo/variants/baru')->assertRedirect('/login');
        $this->get('/app/promo/tiers/baru')->assertRedirect('/login');
        $this->get('/app/promo/rewards/baru')->assertRedirect('/login');
    }

    public function test_crud_varian_dan_sku_otomatis(): void
    {
        $this->actingAs($this->owner());
        $p = Product::create(['name' => 'Kaos', 'selling_price' => 75000, 'active' => true]);

        $this->post('/app/promo/variants', [
            'product_id' => $p->id, 'name' => 'Merah XL', 'selling_price' => 80000, 'current_stock' => 10,
        ])->assertRedirect('/app/product-variants');

        $v = ProductVariant::firstOrFail();
        $this->assertStringStartsWith('SKU', $v->sku);

        $this->put("/app/promo/variants/{$v->id}", [
            'product_id' => $p->id, 'name' => 'Merah XL', 'sku' => $v->sku,
            'selling_price' => 85000, 'current_stock' => 10,
        ])->assertRedirect('/app/product-variants');
        $this->assertSame(85000.0, (float) $v->fresh()->selling_price);

        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $owner = User::where('email', 'owner@pvl.test')->first();
        $order = Order::create(['outlet_id' => $o->id, 'user_id' => $owner->id, 'order_number' => 'ORD-V', 'total_amount' => 85000]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p->id, 'product_variant_id' => $v->id, 'quantity' => 1, 'unit_price' => 85000, 'subtotal' => 85000]);
        $this->delete("/app/promo/variants/{$v->id}")->assertRedirect();
        $this->assertNotNull($v->fresh());
    }

    public function test_crud_tier_dan_guard(): void
    {
        $this->actingAs($this->owner());
        $payload = ['name' => 'Gold', 'min_spent' => 5000000, 'discount_percent' => 7, 'point_multiplier' => 1.5];

        $this->post('/app/promo/tiers', $payload)->assertRedirect('/app/loyalty-program');
        $t = MembershipTier::where('name', 'Gold')->firstOrFail();

        $this->put("/app/promo/tiers/{$t->id}", array_merge($payload, ['discount_percent' => 8]))->assertRedirect('/app/loyalty-program');
        $this->assertSame(8.0, (float) $t->fresh()->discount_percent);

        Customer::create(['name' => 'Sultan', 'membership_tier_id' => $t->id, 'active' => true]);
        $this->delete("/app/promo/tiers/{$t->id}")->assertRedirect();
        $this->assertNotNull($t->fresh());
    }

    public function test_crud_reward(): void
    {
        $this->actingAs($this->owner());
        $payload = ['name' => 'Diskon 20rb', 'points_required' => 200, 'discount_type' => 'fixed', 'discount_value' => 20000];

        $this->post('/app/promo/rewards', $payload)->assertRedirect('/app/loyalty-program');
        $r = LoyaltyReward::where('name', 'Diskon 20rb')->firstOrFail();

        $this->put("/app/promo/rewards/{$r->id}", array_merge($payload, ['points_required' => 250]))->assertRedirect('/app/loyalty-program');
        $this->assertSame(250, $r->fresh()->points_required);

        $this->delete("/app/promo/rewards/{$r->id}")->assertRedirect('/app/loyalty-program');
        $this->assertSame(0, LoyaltyReward::count());
    }
}
