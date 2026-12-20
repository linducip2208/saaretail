<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_returns_200(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_docs_page_returns_200(): void
    {
        $response = $this->get('/docs');
        $response->assertStatus(200);
    }

    public function test_sitemap_returns_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
    }

    public function test_robots_txt_returns_200(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_auth_user_redirects_to_app(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($user)->get('/');
        $response->assertRedirect('/app');
    }

    public function test_pseo_routes_exist(): void
    {
        $this->assertTrue(route('pseo.best-category', ['slug' => 'test']) !== null);
        $this->assertTrue(route('pseo.alternatives-to', ['slug' => 'test']) !== null);
    }

    public function test_admin_login_mengarah_ke_login_tillora(): void
    {
        // Single UI: /admin/login tidak membuka Filament, dialihkan ke /login.
        $response = $this->get('/admin/login');
        $response->assertRedirect('/login');
    }

    public function test_halaman_login_tillora_merender(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_login_mengarahkan_ke_dashboard_tillora(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/app');
    }

    public function test_logout_tillora(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_api_login_endpoint(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);

        $response = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['token', 'user']);
    }

    public function test_api_requires_auth(): void
    {
        $response = $this->getJson('/api/v1/products');
        $response->assertStatus(401);
    }
}
