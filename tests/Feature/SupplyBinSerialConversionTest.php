<?php

namespace Tests\Feature;

use App\Models\BinLocation;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyBinSerialConversionTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@bsc.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function outlet(): Outlet
    {
        return Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/supply/bins/baru')->assertRedirect('/login');
        $this->get('/app/supply/serials/baru')->assertRedirect('/login');
        $this->get('/app/supply/conversions/baru')->assertRedirect('/login');
    }

    public function test_crud_bin_dan_guard_produk(): void
    {
        $this->actingAs($this->owner());
        $o = $this->outlet();
        $payload = ['outlet_id' => $o->id, 'code' => 'A-01', 'name' => 'Rak A1', 'zone' => 'Depan'];

        $this->post('/app/supply/bins', $payload)->assertRedirect('/app/bin-locations');
        $b = BinLocation::where('code', 'A-01')->firstOrFail();

        $this->put("/app/supply/bins/{$b->id}", array_merge($payload, ['name' => 'Rak A1 Baru']))->assertRedirect('/app/bin-locations');
        $this->assertSame('Rak A1 Baru', $b->fresh()->name);

        $p = Product::create(['name' => 'Sabun', 'selling_price' => 5000, 'active' => true, 'bin_location_id' => $b->id]);
        $this->delete("/app/supply/bins/{$b->id}")->assertRedirect();
        $this->assertNotNull($b->fresh());

        $p->update(['bin_location_id' => null]);
        $this->delete("/app/supply/bins/{$b->id}")->assertRedirect('/app/bin-locations');
        $this->assertSame(0, BinLocation::count());
    }

    public function test_crud_serial(): void
    {
        $this->actingAs($this->owner());
        $o = $this->outlet();
        $p = Product::create(['name' => 'HP X', 'selling_price' => 2000000, 'active' => true]);
        $payload = ['product_id' => $p->id, 'outlet_id' => $o->id, 'serial_number' => 'IMEI001', 'status' => 'in_stock'];

        $this->post('/app/supply/serials', $payload)->assertRedirect('/app/serial-numbers');
        $s = SerialNumber::where('serial_number', 'IMEI001')->firstOrFail();

        $this->put("/app/supply/serials/{$s->id}", array_merge($payload, ['status' => 'sold']))->assertRedirect('/app/serial-numbers');
        $this->assertSame('sold', $s->fresh()->status);

        $this->delete("/app/supply/serials/{$s->id}")->assertRedirect('/app/serial-numbers');
        $this->assertSame(0, SerialNumber::count());
    }

    public function test_crud_konversi(): void
    {
        $this->actingAs($this->owner());
        $dus = Unit::create(['name' => 'Dus', 'code' => 'DUS']);
        $pcs = Unit::create(['name' => 'Pcs', 'code' => 'PCS']);
        $payload = ['from_unit_id' => $dus->id, 'to_unit_id' => $pcs->id, 'conversion_rate' => 24];

        $this->post('/app/supply/conversions', $payload)->assertRedirect('/app/unit-conversions');
        $c = UnitConversion::firstOrFail();

        $this->put("/app/supply/conversions/{$c->id}", array_merge($payload, ['conversion_rate' => 12]))->assertRedirect('/app/unit-conversions');
        $this->assertSame(12.0, (float) $c->fresh()->conversion_rate);

        $this->post('/app/supply/conversions', ['from_unit_id' => $dus->id, 'to_unit_id' => $dus->id, 'conversion_rate' => 1])
            ->assertSessionHasErrors('from_unit_id');

        $this->delete("/app/supply/conversions/{$c->id}")->assertRedirect('/app/unit-conversions');
        $this->assertSame(0, UnitConversion::count());
    }
}
