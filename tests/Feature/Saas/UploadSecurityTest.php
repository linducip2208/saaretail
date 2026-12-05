<?php

namespace Tests\Feature\Saas;

class UploadSecurityTest extends SaasTestCase
{
    public function test_client_extension_never_used(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $tenant = $this->makeTenant('toko_upl');
        \App\Support\Saas\TenantContext::set($tenant);
        try {
            // Konten JPEG asli, nama klien jahat (simulasi upload attacker:
            // finfo server-side = image/jpeg, nama = evil.php).
            $img = imagecreatetruecolor(8, 8);
            $tmp = tempnam(sys_get_temp_dir(), 'upl').'.php';
            imagejpeg($img, $tmp);
            imagedestroy($img);
            $file = new \Illuminate\Http\UploadedFile($tmp, 'evil.php', 'image/jpeg', null, true);
            $media = \App\Services\MediaService::store($file, 'general', null, 'alt');
        } finally {
            \App\Support\Saas\TenantContext::clear();
        }
        $this->assertStringEndsWith('.jpg', $media->path);
        $this->assertStringNotContainsString('php', basename($media->path));
        $this->assertStringStartsWith('t/toko_upl/cms/general/', $media->path);
    }

    public function test_base64_polyglot_rejected(): void
    {
        $evil = 'data:image/png;base64,'.base64_encode('<?php echo "pwned"; ?>');
        $ctrl = new \App\Http\Controllers\Api\V1\ProductController();
        $ref = new \ReflectionMethod($ctrl, 'parseBase64Image');
        $this->assertNull($ref->invoke($ctrl, $evil));

        // Gambar PNG valid tetap diterima.
        $img = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        $valid = 'data:image/png;base64,'.base64_encode($png);
        $parsed = $ref->invoke($ctrl, $valid);
        $this->assertNotNull($parsed);
        $this->assertSame('png', $parsed[0]);
    }
}
