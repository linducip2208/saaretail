<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Outlet::factory()->create(['name' => 'Main Outlet', 'active' => true]);
        Product::factory()->count(5)->create(['active' => true]);
    }

    /** User string-role + pivot view-laporan (seperti seeder RolePermissionSeeder). */
    private function userWithLaporan(string $role): User
    {
        $perm = \App\Models\Permission::firstOrCreate(['slug' => 'view-laporan'], ['name' => 'Lihat Laporan', 'group' => 'laporan']);
        $r = \App\Models\Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role)]);
        $r->permissions()->syncWithoutDetaching([$perm->id]);

        // Hook User::booted otomatis menautkan pivot role_user dari kolom string.
        return User::factory()->create(['role' => $role, 'active' => true]);
    }

    public function test_sales_export_csv_downloads_when_authenticated(): void
    {
        $user = $this->userWithLaporan('manager');

        $response = $this->actingAs($user)->get('/export/laporan/penjualan?format=csv');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    }

    public function test_financial_export_csv_downloads_when_authenticated(): void
    {
        $user = $this->userWithLaporan('manager');

        $response = $this->actingAs($user)->get('/export/laporan/keuangan?format=csv');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    }

    public function test_stock_export_csv_downloads_when_authenticated(): void
    {
        $user = $this->userWithLaporan('gudang');

        $response = $this->actingAs($user)->get('/export/laporan/stok?format=csv');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    }

    public function test_unauth_export_redirects_to_login(): void
    {
        $response = $this->get('/export/laporan/penjualan?format=csv');

        $this->assertTrue($response->status() >= 300 && $response->status() < 400);
    }

    public function test_export_tanpa_izin_laporan_ditolak_403(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $this->actingAs($kasir)->get('/export/laporan/penjualan?format=csv')->assertForbidden();
        $this->actingAs($kasir)->get('/export/laporan/keuangan?format=csv')->assertForbidden();
    }
}
