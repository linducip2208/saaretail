<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportDataTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner Import', 'email' => 'owner@import.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_guest_redirected_and_templates_downloadable(): void
    {
        $this->get('/app/import')->assertRedirect('/login');
        $this->post('/app/import/products', [])->assertRedirect('/login');

        $this->actingAs($this->owner());
        $this->get('/app/import')->assertOk()->assertSee('Import Data (CSV)', false);
        $res = $this->get(route('import.template', 'products'))->assertOk();
        $this->assertStringContainsString('selling_price', $res->getContent());
        $this->assertStringContainsString('attachment; filename="template-import-products.csv"', (string) $res->headers->get('Content-Disposition'));
        $this->get(route('import.template', 'customers'))->assertOk()->assertSee('phone', false);
        $this->get(route('import.template', 'unknown'))->assertNotFound();
    }

    public function test_import_products_csv_with_aliases_duplicates_and_errors(): void
    {
        $this->actingAs($this->owner());
        $csv = "nama;kode;harga_beli;harga_jual;stok;stok_minimum\n"
            ."Kopi Susu;SKU-IMP-1;5000;7500;20;5\n"
            ."Teh Manis;SKU-IMP-2;3.000;5.000;10;2\n"
            ."Kopi Susu Dup;SKU-IMP-1;5000;7500;20;5\n"
            .";SKU-IMP-3;1000;2000;5;1\n"
            ."Rusak;SKU-IMP-4;abc;2000;5;1\n";
        $file = UploadedFile::fake()->createWithContent('produk.csv', $csv);

        $res = $this->post(route('import.products'), ['file' => $file]);
        $res->assertRedirect(route('import.index'))->assertSessionHas('success');
        $this->assertSame(2, Product::count());
        $kopi = Product::where('sku', 'SKU-IMP-1')->firstOrFail();
        $this->assertSame('Kopi Susu', $kopi->name);
        $this->assertEquals(20, $kopi->current_stock);
        $this->assertEquals(7500, (float) $kopi->selling_price);
        $this->assertEquals(3000, (float) Product::where('sku', 'SKU-IMP-2')->value('cost_price'));

        $errors = session('import_errors');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('duplikat', implode(' ', $errors));
        $this->assertStringContainsString('wajib diisi', implode(' ', $errors));
        $this->get('/app/import')->assertOk()->assertSee('2 masuk', false)->assertSee('3 dilewati', false);
    }

    public function test_import_customers_csv_skips_duplicates_and_validates_email(): void
    {
        $this->actingAs($this->owner());
        Customer::create(['name' => 'Sudah Ada', 'email' => 'ada@contoh.id', 'phone' => '0811', 'active' => true]);

        $csv = "name,phone,email,address\n"
            ."Budi,08123456789,budi@contoh.id,\"Jl. Merdeka 1\"\n"
            ."Siti,08123456780,,Bandung\n"
            ."Duplikat,0811111,ada@contoh.id,Jakarta\n"
            ."Email Salah,08123456781,bukan-email,Surabaya\n"
            .",08123456782,kosong@contoh.id,Medan\n";
        $file = UploadedFile::fake()->createWithContent('pelanggan.csv', $csv);

        $this->post(route('import.customers'), ['file' => $file])
            ->assertRedirect(route('import.index'))->assertSessionHas('success');

        $this->assertSame(3, Customer::count());
        $this->assertNotNull(Customer::where('email', 'budi@contoh.id')->first());
        $this->assertSame('Bandung', Customer::where('phone', '08123456780')->value('address'));
        $errors = implode(' ', session('import_errors'));
        $this->assertStringContainsString('duplikat', $errors);
        $this->assertStringContainsString('email tidak valid', $errors);
        $this->assertStringContainsString('wajib diisi', $errors);
    }
}
