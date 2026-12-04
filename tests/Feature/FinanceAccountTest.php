<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceAccountTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@fin.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/finance/accounts/baru')->assertRedirect('/login');
        $this->post('/app/finance/accounts', [])->assertRedirect('/login');
    }

    public function test_tanpa_hak_ditolak(): void
    {
        $r = \App\Models\Role::firstOrCreate(['slug' => 'kasir-fin'], ['name' => 'Kasir']);
        $u = User::create([
            'name' => 'Kasir', 'email' => 'kasir@fin.test',
            'password' => 'password', 'role' => 'kasir-fin', 'active' => true,
        ]);
        $u->assignRole($r);

        $this->actingAs($u);
        $this->get('/app/finance/accounts/baru')->assertForbidden();
        $this->post('/app/finance/accounts', ['code' => '1', 'name' => 'X'])->assertForbidden();
    }

    public function test_crud_akun(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/finance/accounts', [
            'code' => '1101', 'name' => 'Kas Kecil', 'type' => 'asset',
            'normal_balance' => 'debit', 'active' => '1',
        ])->assertRedirect('/app/accounts');
        $acc = Account::where('code', '1101')->firstOrFail();

        $this->get("/app/finance/accounts/{$acc->id}/ubah")->assertOk();
        $this->put("/app/finance/accounts/{$acc->id}", [
            'code' => '1101', 'name' => 'Kas Kecil Toko', 'type' => 'asset',
            'normal_balance' => 'debit', 'active' => '1',
        ])->assertRedirect('/app/accounts');
        $this->assertSame('Kas Kecil Toko', $acc->fresh()->name);

        $this->delete("/app/finance/accounts/{$acc->id}")->assertRedirect('/app/accounts');
        $this->assertSame(0, Account::count());
    }

    public function test_hapus_dicegah_bila_terpakai(): void
    {
        $this->actingAs($this->owner());

        $induk = Account::create(['code' => '11', 'name' => 'Aset Lancar', 'type' => 'asset', 'normal_balance' => 'debit']);
        $anak = Account::create(['code' => '1101', 'name' => 'Kas', 'type' => 'asset', 'normal_balance' => 'debit', 'parent_id' => $induk->id]);
        $this->delete("/app/finance/accounts/{$induk->id}")->assertRedirect();
        $this->assertNotNull($induk->fresh());

        $je = JournalEntry::create([
            'journal_number' => JournalEntry::generateNextNumber(),
            'journal_date' => now(), 'description' => 't',
        ]);
        JournalEntryItem::create(['journal_entry_id' => $je->id, 'account_id' => $anak->id, 'debit' => 10, 'credit' => 0]);
        $this->delete("/app/finance/accounts/{$anak->id}")->assertRedirect();
        $this->assertNotNull($anak->fresh());
    }
}
