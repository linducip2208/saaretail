<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Landing page dapat diatur via CMS (Website & Brand → Pengaturan Website):
 * teks hero + visibilitas section + angka statistik.
 */
class LandingCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_merender_bawaan(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('POS Retail — Mudah • Cepat • Terpercaya', false)
            ->assertSee('Kelola Toko Lebih Mudah,', false)
            ->assertSee('id="harga"', false)
            ->assertSee('Percaya Kami');
    }

    public function test_hero_kustom_tampil_dan_disanitasi(): void
    {
        // Jalur simpan admin membersihkan judul via HtmlSanitizer::cleanInline.
        $dirty = 'Judul <script>alert(1)</script><br><span class="x" onclick="evil()">Baru</span>';
        SystemSetting::setValue('landing_hero_badge', 'Toko Saya — Hebat');
        SystemSetting::setValue('landing_hero_title', HtmlSanitizer::cleanInline($dirty));
        SystemSetting::setValue('landing_hero_subtitle', 'Sub kustom');
        SystemSetting::setValue('landing_tagline', 'Tagline kustom');

        $response = $this->get('/')->assertOk();
        $response->assertSee('Toko Saya — Hebat', false);
        $response->assertSee('Sub kustom', false);
        $response->assertSee('Tagline kustom', false);
        $response->assertDontSee('alert(1)', false);
        $response->assertDontSee('evil()', false);
        $response->assertSee('>Baru</span>', false);
        $response->assertSee('Baru', false);
    }

    public function test_section_bisa_disembunyikan(): void
    {
        SystemSetting::setValue('landing_show_pricing', '0');
        SystemSetting::setValue('landing_show_faq', '0');
        SystemSetting::setValue('landing_show_stats', '0');
        SystemSetting::setValue('landing_show_testimonials', '0');
        SystemSetting::setValue('landing_show_press', '0');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="harga"', false)
            ->assertDontSee('Percaya Kami')
            ->assertDontSee('Apa Kata Mereka')
            ->assertDontSee('Diliput Oleh')
            ->assertDontSee('Pertanyaan Umum');
        // Hero tetap ada.
        $this->get('/')->assertSee('Jelajahi Fitur');
    }

    public function test_angka_statistik_kustom(): void
    {
        SystemSetting::setValue('landing_stat_1', '7500');

        $this->get('/')->assertOk()->assertSee('data-target="7500"', false);
    }

    public function test_nav_mobile_dan_harga_bersyarat(): void
    {
        $this->get('/')->assertOk()->assertSee('aria-label="Menu navigasi"', false);

        SystemSetting::setValue('landing_show_pricing', '0');

        $response = $this->get('/')->assertOk();
        $response->assertDontSee('href="#harga"', false);
    }

    public function test_clean_inline_aman(): void
    {
        $out = HtmlSanitizer::cleanInline('A<br><span class="t" style="color:red" onclick="x()">B</span><script>z()</script>');

        $this->assertStringContainsString('<br>', $out);
        $this->assertStringContainsString('<span class="t"', $out);
        $this->assertStringNotContainsString('<script>', $out);
        $this->assertStringNotContainsString('onclick', $out);
    }
}
