<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceJournalTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@jrn.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function akun(): array
    {
        $a = Account::create(['code' => '1101', 'name' => 'Kas', 'type' => 'asset', 'normal_balance' => 'debit']);
        $b = Account::create(['code' => '4101', 'name' => 'Penjualan', 'type' => 'revenue', 'normal_balance' => 'credit']);

        return [$a->id, $b->id];
    }

    private function payload($kas, $jual, $d = 100000, $c = 100000): array
    {
        return [
            'journal_date' => now()->format('Y-m-d'),
            'description' => 'Setoran kas',
            'items' => [
                ['account_id' => $kas, 'description' => null, 'debit' => $d, 'credit' => 0],
                ['account_id' => $jual, 'description' => null, 'debit' => 0, 'credit' => $c],
            ],
        ];
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/finance/journals/baru')->assertRedirect('/login');
        $this->post('/app/finance/journals', [])->assertRedirect('/login');
    }

    public function test_buat_jurnal_seimbang(): void
    {
        $this->actingAs($this->owner());
        [$kas, $jual] = $this->akun();

        $this->post('/app/finance/journals', $this->payload($kas, $jual))
            ->assertRedirect('/app/journal-entries');

        $je = JournalEntry::firstOrFail();
        $this->assertSame('draft', $je->status);
        $this->assertNotEmpty($je->journal_number);
        $this->assertSame(2, $je->items()->count());
    }

    public function test_jurnal_tidak_seimbang_ditolak(): void
    {
        $this->actingAs($this->owner());
        [$kas, $jual] = $this->akun();

        $this->post('/app/finance/journals', $this->payload($kas, $jual, 100000, 90000))
            ->assertStatus(422);
        $this->assertSame(0, JournalEntry::count());
    }

    public function test_posting_mengunci_ubah_dan_hapus(): void
    {
        $this->actingAs($this->owner());
        [$kas, $jual] = $this->akun();
        $this->post('/app/finance/journals', $this->payload($kas, $jual));
        $je = JournalEntry::firstOrFail();

        $this->post("/app/finance/journals/{$je->id}/posting")->assertRedirect('/app/journal-entries');
        $this->assertSame('posted', $je->fresh()->status);

        $this->get("/app/finance/journals/{$je->id}/ubah")->assertStatus(422);
        $this->delete("/app/finance/journals/{$je->id}")->assertStatus(422);

        $this->post("/app/finance/journals/{$je->id}/void")->assertRedirect('/app/journal-entries');
        $this->assertSame('voided', $je->fresh()->status);
    }
}
