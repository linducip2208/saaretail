<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BrandService;
use App\Support\SvgSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandUploadTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@brandup.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'business_name' => 'Toko Uji',
            'primary_color' => '#123456',
            'secondary_color' => '#654321',
            'accent_color' => '#F59E0B',
        ];
    }

    public function test_logo_png_upload_dan_tampil(): void
    {
        Storage::fake('public');
        $owner = $this->owner();

        $res = $this->actingAs($owner)->put(
            route('website.brand.update'),
            $this->payload() + ['logo' => UploadedFile::fake()->image('logo.png', 200, 100)]
        );
        $res->assertRedirect();

        $stored = (string) BrandService::get('primary_logo');
        $this->assertStringStartsWith('settings/', $stored);
        Storage::disk('public')->assertExists($stored);

        $url = (string) BrandService::logoUrl();
        $this->assertStringContainsString('/storage/settings/', $url);

        // Logo tampil di chrome Tillora.
        $this->actingAs($owner)->get('/app')->assertOk()->assertSee($url, false);
    }

    public function test_logo_svg_berbahaya_disanitasi_bukan_ditolak(): void
    {
        Storage::fake('public');

        $evil = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script>'
            . '<rect width="10" height="10"/><a href="javascript:alert(3)"><text>x</text></a></svg>';
        $tmp = tempnam(sys_get_temp_dir(), 'logo') . '.svg';
        file_put_contents($tmp, $evil);
        $file = new UploadedFile($tmp, 'logo.svg', 'image/svg+xml', null, true);

        $res = $this->actingAs($this->owner())->put(
            route('website.brand.update'),
            $this->payload() + ['logo' => $file]
        );
        $res->assertRedirect();

        $stored = (string) BrandService::get('primary_logo');
        $this->assertStringEndsWith('.svg', $stored);
        $content = (string) Storage::disk('public')->get($stored);
        $this->assertStringNotContainsStringIgnoringCase('<script', $content);
        $this->assertStringNotContainsStringIgnoringCase('onload', $content);
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $content);
        $this->assertStringContainsString('<rect', $content);
        @unlink($tmp);
    }

    public function test_favicon_svg_tampil_di_layout(): void
    {
        Storage::fake('public');
        $owner = $this->owner();

        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><circle cx="8" cy="8" r="7"/></svg>';
        $tmp = tempnam(sys_get_temp_dir(), 'fav') . '.svg';
        file_put_contents($tmp, $svg);
        $file = new UploadedFile($tmp, 'favicon.svg', 'image/svg+xml', null, true);

        $this->actingAs($owner)->put(
            route('website.brand.update'),
            $this->payload() + ['favicon' => $file]
        )->assertRedirect();

        $url = (string) BrandService::faviconUrl();
        $this->assertStringContainsString('/storage/settings/', $url);
        $this->actingAs($owner)->get('/app')->assertOk()->assertSee($url, false);
        @unlink($tmp);
    }

    public function test_favicon_ico_diterima(): void
    {
        Storage::fake('public');
        $owner = $this->owner();

        // ICO 16x16 minimal yang valid (ICONDIR + BITMAPINFOHEADER + mask).
        $xor = str_repeat("\x00", 16 * 16 * 4);
        $and = str_repeat("\x00", 16 * 16 / 8);
        $bmp = pack('V', 40) . pack('V', 16) . pack('V', 32) . pack('v', 1) . pack('v', 32)
            . pack('V', 0) . pack('V', 0) . pack('V', 0) . pack('V', 0) . pack('V', 0) . pack('V', 0);
        $ico = pack('v', 0) . pack('v', 1) . pack('v', 1)
            . chr(16) . chr(16) . chr(0) . chr(0) . pack('v', 1) . pack('v', 32)
            . pack('V', strlen($bmp . $xor . $and)) . pack('V', 6 + 16)
            . $bmp . $xor . $and;
        $tmp = tempnam(sys_get_temp_dir(), 'fav') . '.ico';
        file_put_contents($tmp, $ico);
        $file = new UploadedFile($tmp, 'favicon.ico', 'image/vnd.microsoft.icon', null, true);

        $this->actingAs($owner)->put(
            route('website.brand.update'),
            $this->payload() + ['favicon' => $file]
        )->assertRedirect();

        $stored = (string) BrandService::get('favicon');
        $this->assertStringEndsWith('.ico', $stored);
        Storage::disk('public')->assertExists($stored);
        @unlink($tmp);
    }

    public function test_logo_lama_dihapus_saat_diganti(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());

        $this->put(route('website.brand.update'), $this->payload() + ['logo' => UploadedFile::fake()->image('satu.png')])->assertRedirect();
        $first = (string) BrandService::get('primary_logo');

        $this->put(route('website.brand.update'), $this->payload() + ['logo' => UploadedFile::fake()->image('dua.png')])->assertRedirect();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists((string) BrandService::get('primary_logo'));
    }

    public function test_sanitizer_menolak_xxe_dan_doctype(): void
    {
        $xxe = '<svg xmlns="http://www.w3.org/2000/svg"><!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><text>&xxe;</text></svg>';
        $this->assertNull(SvgSanitizer::clean($xxe));

        $laughs = '<svg xmlns="http://www.w3.org/2000/svg"><!DOCTYPE l [<!ENTITY a "1234567890">]><text>a</text></svg>';
        $this->assertNull(SvgSanitizer::clean($laughs));
    }

    public function test_sanitizer_buang_animate_dan_href_asing_tapi_pertahankan_gradien(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g"><stop offset="0" stop-color="#fff"/></linearGradient></defs>'
            . '<rect width="10" height="10" fill="url(#g)"/>'
            . '<animate attributeName="x" values="0;10" dur="1s"/>'
            . '<use href="https://evil.example/x.svg#y"/></svg>';
        $clean = (string) SvgSanitizer::clean($svg);
        $this->assertStringNotContainsStringIgnoringCase('<animate', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
        $this->assertStringContainsString('url(#g)', $clean);
    }
    public function test_sanitizer_menolak_non_svg(): void
    {
        $this->assertNull(SvgSanitizer::clean('<html><body>x</body></html>'));
        $this->assertNull(SvgSanitizer::clean('bukan xml sama sekali {{{'));
        $this->assertNull(SvgSanitizer::clean(str_repeat('a', 3 * 1024 * 1024)));
        $ok = SvgSanitizer::clean('<svg xmlns="http://www.w3.org/2000/svg"><rect width="5" height="5"/></svg>');
        $this->assertStringContainsString('<rect', (string) $ok);
    }

    public function test_svg_dengan_ekstensi_png_palsu_tetap_disanitasi(): void
    {
        Storage::fake('public');

        // Bypass klasik: konten SVG berbahaya, nama file logo.png.
        // Deteksi berbasis KONTEN wajib mengarahkan ke sanitizer,
        // bukan ke penyimpanan langsung (stored-XSS).
        $evil = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><rect width="10" height="10"/></svg>';
        $tmp = tempnam(sys_get_temp_dir(), 'spoof') . '.png';
        file_put_contents($tmp, $evil);
        $file = new UploadedFile($tmp, 'logo.png', 'image/png', null, true);

        $this->actingAs($this->owner())->put(
            route('website.brand.update'),
            $this->payload() + ['logo' => $file]
        )->assertRedirect();

        $stored = (string) BrandService::get('primary_logo');
        $this->assertStringEndsWith('.svg', $stored);
        $content = (string) Storage::disk('public')->get($stored);
        $this->assertStringNotContainsStringIgnoringCase('<script', $content);
        $this->assertStringNotContainsStringIgnoringCase('onload', $content);
        $this->assertStringContainsString('<rect', $content);
        @unlink($tmp);
    }
}
