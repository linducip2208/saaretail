<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WriteOff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyWriteoffTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@swo.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/supply/writeoffs/baru')->assertRedirect('/login');
        $this->post('/app/supply/writeoffs', [])->assertRedirect('/login');
    }

    public function test_writeoff_mengurangi_stok_dan_posting_jurnal(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $p = Product::create(['name' => 'Susu', 'selling_price' => 15000, 'cost_price' => 10000, 'current_stock' => 20, 'active' => true]);

        $this->post('/app/supply/writeoffs', [
            'product_id' => $p->id, 'outlet_id' => $o->id,
            'quantity' => 3, 'unit_cost' => 10000, 'reason' => 'expired',
        ])->assertRedirect('/app/stock-adjustments');

        $wo = WriteOff::firstOrFail();
        $this->assertStringStartsWith('WO-', $wo->writeoff_number);
        $this->assertSame(30000.0, (float) $wo->total_loss);
        $this->assertSame(17, $p->fresh()->current_stock);

        $mov = StockMovement::where('reference_type', 'writeoff')->firstOrFail();
        $this->assertSame(-3, (int) $mov->quantity);

        $je = JournalEntry::where('reference_type', 'writeoff')->where('status', 'posted')->firstOrFail();
        $this->assertSame(30000.0, (float) $je->items()->sum('debit'));
        $this->assertSame(30000.0, (float) $je->items()->sum('credit'));
    }

    public function test_alasan_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $p = Product::create(['name' => 'Susu', 'selling_price' => 15000, 'active' => true]);

        $this->post('/app/supply/writeoffs', [
            'product_id' => $p->id, 'outlet_id' => $o->id,
            'quantity' => 1, 'unit_cost' => 10000, 'reason' => 'dicuri-jin',
        ])->assertSessionHasErrors('reason');
        $this->assertSame(0, WriteOff::count());
    }
}
