<?php

namespace Tests\Feature;

use App\Models\CompanyAsset;
use App\Models\Customer;
use App\Models\CustomerDeposit;
use App\Models\Installment;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceAssetDepositTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@adp.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function outlet(): Outlet
    {
        return Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/finance/assets/baru')->assertRedirect('/login');
        $this->get('/app/finance/deposits/baru')->assertRedirect('/login');
        $this->get('/app/finance/installments/baru')->assertRedirect('/login');
    }

    public function test_crud_aset_dan_kode_otomatis(): void
    {
        $this->actingAs($this->owner());
        $o = $this->outlet();
        $payload = [
            'name' => 'Meja Kasir', 'outlet_id' => $o->id, 'category' => 'furniture',
            'purchase_date' => now()->format('Y-m-d'), 'purchase_value' => 2500000,
            'useful_life_months' => 50, 'status' => 'active',
        ];

        $this->post('/app/finance/assets', $payload)->assertRedirect('/app/company-assets');
        $a = CompanyAsset::firstOrFail();
        $this->assertStringStartsWith('AST-', $a->asset_code);
        $this->assertSame(2500000.0, (float) $a->current_value);

        $this->put("/app/finance/assets/{$a->id}", array_merge($payload, ['name' => 'Meja Kasir Baru']))->assertRedirect('/app/company-assets');
        $this->assertSame('Meja Kasir Baru', $a->fresh()->name);

        $this->delete("/app/finance/assets/{$a->id}")->assertRedirect('/app/company-assets');
        $this->assertSame(0, CompanyAsset::count());
    }

    public function test_deposit_mengoreksi_saldo(): void
    {
        $this->actingAs($this->owner());
        $o = $this->outlet();
        $c = Customer::create(['name' => 'Budi', 'deposit_balance' => 10000, 'active' => true]);

        $this->post('/app/finance/deposits', [
            'customer_id' => $c->id, 'outlet_id' => $o->id,
            'type' => 'topup', 'amount' => 50000,
        ])->assertRedirect('/app/customer-deposits');

        $this->assertSame(60000.0, (float) $c->fresh()->deposit_balance);
        $d = CustomerDeposit::firstOrFail();
        $this->assertSame(60000.0, (float) $d->balance_after);

        $this->post('/app/finance/deposits', [
            'customer_id' => $c->id, 'outlet_id' => $o->id,
            'type' => 'deduct', 'amount' => 20000,
        ])->assertRedirect('/app/customer-deposits');
        $this->assertSame(40000.0, (float) $c->fresh()->deposit_balance);
    }

    public function test_cicilan_dengan_jadwal(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = $this->outlet();
        $order = Order::create([
            'outlet_id' => $o->id, 'user_id' => $owner->id, 'order_number' => 'ORD-1',
            'total_amount' => 300000,
        ]);

        $this->post('/app/finance/installments', [
            'order_id' => $order->id, 'installment_number' => 1,
            'amount' => 300000, 'due_date' => now()->addMonth()->format('Y-m-d'),
            'status' => 'pending',
            'schedules' => [
                ['due_date' => now()->addMonth()->format('Y-m-d'), 'amount' => 100000],
                ['due_date' => now()->addMonths(2)->format('Y-m-d'), 'amount' => 200000],
            ],
        ])->assertRedirect('/app/installments');

        $inst = Installment::firstOrFail();
        $this->assertSame(2, $inst->schedules()->count());
        $this->assertSame([1, 2], $inst->schedules()->orderBy('sequence')->pluck('sequence')->all());
    }
}
