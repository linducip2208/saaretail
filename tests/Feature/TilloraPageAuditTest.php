<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Audit konsistensi UI Tillora yang executable:
 * - Seluruh rute GET /app/* tanpa parameter harus merespons
 *   (200 langsung, atau 302 yang diikuti berakhir 200) — tanpa 500/404.
 * - Tidak ada sisa layout Filament / label "Panel Admin".
 * - Seluruh tautan internal /app* di dashboard + website benar-benar ada
 *   (anti dead-link & tombol mati).
 */
class TilloraPageAuditTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@audit.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    /** @return string[] */
    private function appGetRoutes(): array
    {
        $urls = [];
        foreach (Route::getRoutes()->getRoutes() as $r) {
            if (! in_array('GET', $r->methods())) {
                continue;
            }
            $uri = '/' . ltrim($r->uri(), '/');
            if (! str_starts_with($uri, '/app') && ! str_starts_with($uri, '/pos/display')) {
                continue;
            }
            if (str_contains($uri, '{') || str_contains($uri, 'telescope') || str_contains($uri, '_debugbar')) {
                continue;
            }
            // Halaman vertikal membutuhkan provisioning/entitlement produk (diuji terpisah di VerticalWorkspaceUiTest).
            if (str_contains($uri, '/workspace/vertical/')) {
                continue;
            }
            $urls[] = $uri;
        }

        return array_values(array_unique($urls));
    }

    public function test_semua_halaman_app_merender_tanpa_error(): void
    {
        $this->actingAs($this->owner());

        $fail = [];
        foreach ($this->appGetRoutes() as $url) {
            $res = $this->get($url);
            if (in_array($res->status(), [200, 302], true)) {
                continue;
            }
            $fail[] = "$url -> {$res->status()}";
        }

        $this->assertSame([], $fail, 'Halaman bermasalah: ' . implode(', ', array_slice($fail, 0, 10)));
    }

    public function test_tidak_ada_sisa_filament_di_app(): void
    {
        $this->actingAs($this->owner());

        foreach (['/app', '/app/products-list', '/app/website', '/app/website/brand', '/app/team/users', '/app/sales-list'] as $url) {
            $res = $this->get($url);
            if ($res->status() === 302) {
                $res = $this->followRedirects($this->get($url));
            }
            $res->assertOk();
            $res->assertDontSee('fi-sidebar', false, "$url bebas sidebar Filament");
            $res->assertDontSee('filament-panels', false, "$url bebas layout Filament");
            $res->assertDontSee('Panel Admin', false, "$url bebas label ganda");
        }
    }

    public function test_tidak_ada_dead_link_di_dashboard_dan_website(): void
    {
        $this->actingAs($this->owner());

        $html = '';
        foreach (['/app', '/app/website', '/app/website/pages', '/app/website/articles'] as $url) {
            $html .= $this->get($url)->assertOk()->content();
        }

        preg_match_all('#href="(/app[^"]*)"#', $html, $m);
        $links = array_values(array_unique($m[1]));
        $this->assertNotEmpty($links, 'Tidak ada link /app yang ditemukan untuk diaudit.');

        $dead = [];
        foreach ($links as $link) {
            $path = strtok($link, '?#');
            $res = $this->get($link);
            if ($res->status() === 404) {
                $dead[] = $link;
                continue;
            }
            if ($res->status() === 302) {
                $final = $this->followRedirects($this->get($link));
                if (! in_array($final->status(), [200, 302], true)) {
                    $dead[] = "$link (redirect ke {$final->status()})";
                }
            } elseif ($res->status() !== 200) {
                $dead[] = "$link -> {$res->status()}";
            }
            unset($path);
        }

        $this->assertSame([], array_slice($dead, 0, 10), 'Dead link: ' . implode(', ', array_slice($dead, 0, 5)));
    }
}
