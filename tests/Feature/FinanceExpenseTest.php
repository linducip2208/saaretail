<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@exp.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function outlet(): Outlet
    {
        return Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/finance/expenses/baru')->assertRedirect('/login');
        $this->post('/app/finance/expenses', [])->assertRedirect('/login');
    }

    public function test_crud_biaya(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = $this->outlet();

        $this->post('/app/finance/expenses', [
            'outlet_id' => $o->id, 'category' => 'operasional',
            'amount' => 75000, 'expense_date' => now()->format('Y-m-d'),
            'description' => 'Beli plastik',
        ])->assertRedirect('/app/expenses');

        $e = Expense::firstOrFail();
        $this->assertSame($owner->id, $e->user_id);

        $this->put("/app/finance/expenses/{$e->id}", [
            'outlet_id' => $o->id, 'category' => 'utilities',
            'amount' => 80000, 'expense_date' => now()->format('Y-m-d'),
            'description' => 'Bayar listrik',
        ])->assertRedirect('/app/expenses');
        $this->assertSame('utilities', $e->fresh()->category);

        $this->delete("/app/finance/expenses/{$e->id}")->assertRedirect('/app/expenses');
        $this->assertSame(0, Expense::count());
    }

    public function test_kategori_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->owner());
        $o = $this->outlet();

        $this->post('/app/finance/expenses', [
            'outlet_id' => $o->id, 'category' => 'judi',
            'amount' => 1000, 'expense_date' => now()->format('Y-m-d'),
            'description' => 'x',
        ])->assertSessionHasErrors('category');
    }
}
