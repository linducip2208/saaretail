<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Single UI Tillora: /admin tidak lagi membuka panel Filament.
 * Seluruh halaman GET /admin/* dialihkan ke padanan /app*.
 */
class AdminDashboardRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_home_redirects_to_app_dashboard(): void
    {
        // active diisi default DB (true); refresh agar atribut ada di model memori.
        $user = User::factory()->create(['role' => 'admin', 'active' => true]);

        // /admin sengaja dialihkan ke dashboard retail /app.
        $this->actingAs($user)->get('/admin')->assertRedirect('/app');
        // Single UI: /admin?panel=1 pun TIDAK membuka Filament.
        $this->actingAs($user)->get('/admin?panel=1')->assertRedirect('/app');

        $response = $this->actingAs($user)->get('/app');
        $response->assertOk();
        $response->assertSee('app-topbar', false);
    }

    public function test_tidak_ada_dual_navigation_panel_admin(): void
    {
        // Label "Panel Admin" sudah dihapus dari seluruh UI Tillora.
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $this->actingAs($owner)->get('/app')
            ->assertOk()
            ->assertDontSee('Panel Admin', false)
            ->assertSee('/app/team/users', false);

        $kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $this->actingAs($kasir)->get('/app')
            ->assertOk()
            ->assertDontSee('Panel Admin', false);
    }
}
