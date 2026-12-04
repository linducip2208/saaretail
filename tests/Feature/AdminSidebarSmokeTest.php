<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Single UI Tillora: halaman resource Filament tidak lagi diakses langsung;
 * GET /admin/products dialihkan ke daftar produk Tillora.
 */
class AdminSidebarSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_filament_dialihkan_ke_tillora(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);

        $this->actingAs($owner)->get('/admin/products')->assertRedirect('/app/products-list');
        $this->actingAs($owner)->get('/admin/orders')->assertRedirect('/app/sales-list');
        $this->actingAs($owner)->get('/admin/users')->assertRedirect('/app/team/users');
        $this->actingAs($owner)->get('/admin/cms-pages')->assertRedirect('/app/website/pages');
        $this->actingAs($owner)->get('/admin/journal-entries')->assertRedirect('/app/journal-entries');
        $this->actingAs($owner)->get('/admin/gift-cards')->assertRedirect('/app/coupons');
        $this->actingAs($owner)->get('/admin/outlets')->assertRedirect('/app/stores-list');
        $this->actingAs($owner)->get('/admin/purchase-requisitions')->assertRedirect('/app/purchase-requisitions');
        $this->actingAs($owner)->get('/admin/tidak-ada-xyz')->assertRedirect('/app');

        // Halaman Tillora tujuan tetap merender data asli.
        $this->actingAs($owner)->get('/app/products-list')->assertOk();
    }

    public function test_user_nonaktif_ditolak_masuk_panel(): void
    {
        $mati = User::factory()->create(['role' => 'kasir', 'active' => false]);

        $this->actingAs($mati)->get('/admin')->assertForbidden();
    }
}
