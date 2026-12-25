<?php

namespace Tests\Feature;

use App\Models\BankStatement;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FinanceBankImportTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@bnk.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/finance/bank-import/baru')->assertRedirect('/login');
        $this->post('/app/finance/bank-import', [])->assertRedirect('/login');
    }

    public function test_impor_csv_dan_duplikat_dilewati(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);

        $csv = "tanggal,deskripsi,referensi,debit,kredit,saldo\n"
            . "2026-12-01,Transfer masuk,REF001,0,500000,1500000\n"
            . "2026-12-02,Tarik tunai,REF002,200000,0,1300000\n"
            . "baris-rusak\n";
        $file = UploadedFile::fake()->createWithContent('mutasi.csv', $csv);

        $this->post('/app/finance/bank-import', [
            'outlet_id' => $o->id, 'bank_name' => 'BCA',
            'account_number' => '123456', 'file' => $file,
        ])->assertRedirect('/app/bank-statements');

        $this->assertSame(2, BankStatement::count());
        $this->assertSame('Transfer masuk', BankStatement::where('reference', 'REF001')->first()->description);

        // Impor ulang file sama: duplikat dilewati, tidak dobel.
        $file2 = UploadedFile::fake()->createWithContent('mutasi.csv', $csv);
        $this->post('/app/finance/bank-import', [
            'outlet_id' => $o->id, 'bank_name' => 'BCA',
            'account_number' => '123456', 'file' => $file2,
        ])->assertRedirect('/app/bank-statements');
        $this->assertSame(2, BankStatement::count());
    }

    public function test_rekonsiliasi_manual_mutasi_bank_dan_isolasi_outlet(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $statement = BankStatement::create([
            'outlet_id' => $o->id, 'bank_name' => 'BCA', 'account_number' => '123',
            'transaction_date' => now()->toDateString(), 'description' => 'Transfer masuk',
            'reference' => 'REF009', 'debit' => 0, 'credit' => 250000, 'balance' => 250000,
        ]);

        $this->post(route('finance.bank-statements.reconcile', $statement->getKey()), [
            'matched' => 1, 'matched_transaction_type' => 'payment', 'matched_transaction_id' => 99,
        ])->assertRedirect();
        $statement->refresh();
        $this->assertTrue($statement->is_matched);
        $this->assertSame('payment', $statement->matched_transaction_type);
        $this->assertSame(99, $statement->matched_transaction_id);

        $this->get('/app/bank-statements')->assertOk()->assertSee('Matched', false);

        // Batalkan kecocokan.
        $this->post(route('finance.bank-statements.reconcile', $statement->getKey()), ['matched' => 0])
            ->assertRedirect();
        $statement->refresh();
        $this->assertFalse($statement->is_matched);
        $this->assertNull($statement->matched_transaction_type);
        $this->assertNull($statement->matched_transaction_id);

        // User tanpa akses outlet ditolak (403).
        $otherOutlet = Outlet::create(['name' => 'Cabang', 'code' => 'CBG', 'active' => true]);
        $staff = User::create([
            'name' => 'Kasir Cabang', 'email' => 'cabang@bnk.test',
            'password' => 'password', 'role' => 'kasir', 'active' => true,
        ]);
        $staff->outlets()->attach($otherOutlet->id);
        $staff->roles()->sync(\App\Models\Role::where('slug', 'kasir')->pluck('id'));
        $this->actingAs($staff->fresh());
        $res = $this->post(route('finance.bank-statements.reconcile', $statement->getKey()), ['matched' => 1]);
        $this->assertContains($res->getStatusCode(), [403, 404]);
        $this->assertFalse($statement->fresh()->is_matched);
    }
}
