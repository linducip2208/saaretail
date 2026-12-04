<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes penerimaan konsolidasi routing (Phase 3 + 8):
 * login -> /app, /admin -> Tillora, tanpa loop, CRUD tersimpan,
 * CMS terbit tampil publik, dan tidak ada layout Filament di /app.
 */
class AdminRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner', 'active' => true]);
    }

    public function test_login_mengarahkan_ke_app(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/app');
    }

    public function test_admin_selalu_ke_tillora_tanpa_loop(): void
    {
        $this->actingAs($this->owner());

        foreach (['/admin', '/admin?panel=1', '/admin/login', '/admin/products', '/admin/xyz-tidak-ada'] as $url) {
            $res = $this->get($url);
            $res->assertRedirect();
            $target = $res->headers->get('Location');
            $this->assertStringStartsNotWith('http://localhost/admin', $target ?? '', "$url harus keluar dari /admin");
            // Ikuti redirect: harus berakhir 200 tanpa loop.
            $this->followRedirects($this->get($url))->assertOk();
        }
    }

    public function test_tamu_admin_dialihkan_login_tanpa_loop(): void
    {
        $this->get('/admin/products')->assertRedirect('/app/products-list');
        // Ikuti rantai: /admin/* -> /app/* -> /login, berakhir 200 tanpa loop.
        $this->followRedirects($this->get('/admin/products'))->assertOk();
    }

    public function test_semua_menu_membuka_halaman_yang_benar(): void
    {
        $this->actingAs($this->owner());

        foreach ([
            '/app', '/app/products-list', '/app/team/users', '/app/master/categories',
            '/app/website/brand', '/app/website/pages', '/app/blog-posts', '/app/sales-list',
        ] as $url) {
            $this->get($url)->assertOk("menu $url");
        }
    }

    public function test_crud_master_tersimpan(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/master/categories', ['name' => 'Sembako'])
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'sembako']);

        $cat = Category::where('slug', 'sembako')->firstOrFail();
        $this->put("/app/master/categories/{$cat->id}", ['name' => 'Sembako Baru'])
            ->assertRedirect(route('master.categories'));
        $this->assertDatabaseHas('categories', ['name' => 'Sembako Baru']);
    }

    public function test_cms_terbit_tampil_publik(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/pages', [
            'title' => 'Tentang Kami', 'content' => '<p>Halo</p>',
            'status' => 'published', 'published_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/app/website/pages');

        $page = CmsPage::where('slug', 'tentang-kami')->firstOrFail();
        $this->get('/halaman/tentang-kami')->assertOk()->assertSee('Halo', false);
        $this->assertNotNull($page->slug);
    }

    public function test_tidak_ada_layout_filament_di_app(): void
    {
        $this->actingAs($this->owner());

        foreach (['/app', '/app/products-list', '/app/website/pages', '/app/team/users'] as $url) {
            $res = $this->get($url)->assertOk();
            $res->assertDontSee('fi-sidebar', false, "$url bebas sidebar Filament");
            $res->assertDontSee('filament-panels', false, "$url bebas layout Filament");
        }
    }
}
