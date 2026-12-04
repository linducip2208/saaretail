<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyTransferTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@str.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/supply/transfers/baru')->assertRedirect('/login');
        $this->post('/app/supply/transfers', [])->assertRedirect('/login');
    }

    public function test_alur_transfer_draft_kirim_terima(): void
    {
        $this->actingAs($this->owner());
        $a = Outlet::create(['name' => 'Gudang', 'code' => 'GDG', 'active' => true]);
        $b = Outlet::create(['name' => 'Toko', 'code' => 'TKO', 'active' => true]);
        $p = Product::create(['name' => 'Sabun', 'selling_price' => 5000, 'active' => true]);

        $this->post('/app/supply/transfers', [
            'from_outlet_id' => $a->id, 'to_outlet_id' => $b->id,
            'items' => [['product_id' => $p->id, 'quantity' => 5]],
        ])->assertRedirect('/app/stock-transfers');

        $t = StockTransfer::firstOrFail();
        $this->assertStringStartsWith('STF-', $t->transfer_number);

        $this->post('/app/supply/transfers', [
            'from_outlet_id' => $a->id, 'to_outlet_id' => $a->id,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('from_outlet_id');

        $this->post("/app/supply/transfers/{$t->id}/send")->assertRedirect('/app/stock-transfers');
        $this->assertSame('sent', $t->fresh()->status);

        $this->post("/app/supply/transfers/{$t->id}/receive")->assertRedirect('/app/stock-transfers');
        $this->assertSame('received', $t->fresh()->status);
        $this->assertSame(1, StockMovement::where('reference_type', 'transfer')->where('type', 'out')->count());
        $this->assertSame(1, StockMovement::where('reference_type', 'transfer')->where('type', 'in')->count());

        $this->post("/app/supply/transfers/{$t->id}/receive")->assertStatus(422);
    }

    public function test_draft_bisa_dibatalkan_dan_dihapus(): void
    {
        $this->actingAs($this->owner());
        $a = Outlet::create(['name' => 'Gudang', 'code' => 'GDG', 'active' => true]);
        $b = Outlet::create(['name' => 'Toko', 'code' => 'TKO', 'active' => true]);
        $p = Product::create(['name' => 'Sabun', 'selling_price' => 5000, 'active' => true]);
        $payload = ['from_outlet_id' => $a->id, 'to_outlet_id' => $b->id, 'items' => [['product_id' => $p->id, 'quantity' => 2]]];

        $this->post('/app/supply/transfers', $payload)->assertRedirect('/app/stock-transfers');
        $t1 = StockTransfer::orderByDesc('id')->firstOrFail();
        $this->post("/app/supply/transfers/{$t1->id}/cancel")->assertRedirect('/app/stock-transfers');
        $this->assertSame('cancelled', $t1->fresh()->status);

        $this->post('/app/supply/transfers', $payload)->assertRedirect('/app/stock-transfers');
        $t2 = StockTransfer::orderByDesc('id')->firstOrFail();
        $this->delete("/app/supply/transfers/{$t2->id}")->assertRedirect('/app/stock-transfers');
        $this->assertSame(1, StockTransfer::count());
    }
}
