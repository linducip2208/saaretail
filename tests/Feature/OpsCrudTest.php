<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpsCrudTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@ops.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function outlet(): Outlet
    {
        return Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/ops/attendances/baru')->assertRedirect('/login');
        $this->get('/app/ops/providers/baru')->assertRedirect('/login');
        $this->get('/app/ops/outlets/baru')->assertRedirect('/login');
        $this->get('/app/ops/groups/baru')->assertRedirect('/login');
    }

    public function test_absensi_dibuat_dan_dihapus(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = $this->outlet();

        $this->post('/app/ops/attendances', [
            'user_id' => $owner->id, 'outlet_id' => $o->id,
            'date' => now()->format('Y-m-d'), 'clock_in' => '08:00',
            'status' => 'present',
        ])->assertRedirect('/app/attendances');
        $a = Attendance::firstOrFail();

        $this->delete("/app/ops/attendances/{$a->id}")->assertRedirect('/app/attendances');
        $this->assertSame(0, Attendance::count());
    }

    public function test_provider_kunci_terenkripsi(): void
    {
        $this->actingAs($this->owner());
        $payload = [
            'name' => 'Midtrans', 'type' => 'payment', 'api_format' => 'rest-redirect',
            'base_url' => 'https://api.midtrans.com', 'api_key' => 'RAHASIA-123',
        ];

        $this->post('/app/ops/providers', $payload)->assertRedirect('/app/providers');
        $p = Provider::where('name', 'Midtrans')->firstOrFail();
        $this->assertNotSame('RAHASIA-123', $p->api_key_encrypted);
        $this->assertSame('RAHASIA-123', $p->decryptApiKey());

        $this->put("/app/ops/providers/{$p->id}", array_merge($payload, ['name' => 'Midtrans VA']))->assertRedirect('/app/providers');
        $this->assertSame('RAHASIA-123', $p->fresh()->decryptApiKey());

        $m = PaymentMethod::create(['name' => 'VA BCA', 'code' => 'VA-BCA', 'provider_id' => $p->id, 'active' => true]);
        $this->delete("/app/ops/providers/{$p->id}")->assertRedirect();
        $this->assertNotNull($p->fresh());

        $m->delete();
        $this->delete("/app/ops/providers/{$p->id}")->assertRedirect('/app/providers');
        $this->assertSame(0, Provider::count());
    }

    public function test_outlet_dinonaktifkan_bila_terpakai(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->post('/app/ops/outlets', ['name' => 'Cabang Baru', 'code' => 'CB1'])->assertRedirect('/app/stores-list');
        $o = Outlet::where('code', 'CB1')->firstOrFail();

        $this->put("/app/ops/outlets/{$o->id}", ['name' => 'Cabang Baru 2', 'code' => 'CB1'])->assertRedirect('/app/stores-list');

        \App\Models\Product::create(['name' => 'Teh', 'selling_price' => 5000, 'active' => true, 'outlet_id' => $o->id]);
        $this->delete("/app/ops/outlets/{$o->id}")->assertRedirect('/app/stores-list');
        $this->assertFalse((bool) $o->fresh()->active);
        $this->assertNotNull(Outlet::find($o->id));
    }

    public function test_crud_grup_pelanggan(): void
    {
        $this->actingAs($this->owner());
        $payload = ['name' => 'VIP', 'discount_percent' => 10, 'min_spent' => 1000000];

        $this->post('/app/ops/groups', $payload)->assertRedirect('/app/customer-groups');
        $g = CustomerGroup::where('name', 'VIP')->firstOrFail();

        $this->put("/app/ops/groups/{$g->id}", array_merge($payload, ['discount_percent' => 15]))->assertRedirect('/app/customer-groups');
        $this->assertSame(15.0, (float) $g->fresh()->discount_percent);

        Customer::create(['name' => 'Ani', 'customer_group_id' => $g->id, 'active' => true]);
        $this->delete("/app/ops/groups/{$g->id}")->assertRedirect();
        $this->assertNotNull($g->fresh());
    }
}
