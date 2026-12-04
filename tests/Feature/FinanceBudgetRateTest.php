<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\ExchangeRate;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceBudgetRateTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@bud.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/finance/budgets/baru')->assertRedirect('/login');
        $this->get('/app/finance/rates/baru')->assertRedirect('/login');
    }

    public function test_crud_anggaran_dan_unik_periode(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $payload = ['outlet_id' => $o->id, 'year' => 2026, 'month' => 12, 'revenue_target' => 1000000, 'expense_limit' => 400000];

        $this->post('/app/finance/budgets', $payload)->assertRedirect('/app/budgets');
        $this->post('/app/finance/budgets', $payload)->assertSessionHasErrors('year');
        $this->assertSame(1, Budget::count());

        $b = Budget::firstOrFail();
        $this->put("/app/finance/budgets/{$b->id}", array_merge($payload, ['revenue_target' => 2000000]))->assertRedirect('/app/budgets');
        $this->assertSame(2000000, (int) $b->fresh()->revenue_target);

        $this->delete("/app/finance/budgets/{$b->id}")->assertRedirect('/app/budgets');
        $this->assertSame(0, Budget::count());
    }

    public function test_crud_kurs(): void
    {
        $this->actingAs($this->owner());
        $payload = ['currency' => 'USD', 'rate' => 16250.5, 'effective_date' => now()->format('Y-m-d')];

        $this->post('/app/finance/rates', $payload)->assertRedirect('/app/exchange-rates');
        $r = ExchangeRate::firstOrFail();

        $this->put("/app/finance/rates/{$r->id}", array_merge($payload, ['rate' => 16300]))->assertRedirect('/app/exchange-rates');
        $this->assertSame(16300.0, (float) $r->fresh()->rate);

        $this->post('/app/finance/rates', array_merge($payload, ['currency' => 'XXX']))->assertSessionHasErrors('currency');

        $this->delete("/app/finance/rates/{$r->id}")->assertRedirect('/app/exchange-rates');
        $this->assertSame(0, ExchangeRate::count());
    }
}
