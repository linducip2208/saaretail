<?php

namespace Tests\Feature\Saas;

use App\Support\Saas\BackupCrypto;
use App\Support\Saas\TenantContext;
use App\Services\Seo\IndexNowService;
use Tests\TestCase;

class BackupStreamingTest extends SaasTestCase
{
    public function test_streaming_encrypt_decrypt_roundtrip(): void
    {
        if (! function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')) {
            $this->markTestSkipped('sodium tidak tersedia.');
        }
        $plain = tempnam(sys_get_temp_dir(), 'pl_');
        $enc = $plain.'.enc';
        // > 2 chunk (2x65536 + sisa) agar framing multi-chunk teruji.
        $data = random_bytes(65536 * 2 + 12345);
        file_put_contents($plain, $data);

        BackupCrypto::encryptFile($plain, $enc);
        $this->assertStringStartsWith('SBS2', (string) file_get_contents($enc, false, null, 0, 4));

        $tmp = BackupCrypto::decryptToTemp($enc);
        $this->assertSame($data, (string) file_get_contents($tmp));

        @unlink($plain);
        @unlink($enc);
        @unlink($tmp);
    }

    public function test_legacy_v1_backup_still_decryptable(): void
    {
        $plain = tempnam(sys_get_temp_dir(), 'pl_');
        $enc = $plain.'.enc';
        file_put_contents($plain, 'warisan-v1');
        $iv = random_bytes(16);
        $cipher = openssl_encrypt('warisan-v1', 'AES-256-CBC', BackupCrypto::key(), OPENSSL_RAW_DATA, $iv);
        file_put_contents($enc, $iv.$cipher);

        $tmp = BackupCrypto::decryptToTemp($enc);
        $this->assertSame('warisan-v1', (string) file_get_contents($tmp));

        @unlink($plain);
        @unlink($enc);
        @unlink($tmp);
    }

    public function test_indexnow_uses_tenant_primary_domain(): void
    {
        $tenant = $this->makeTenant('toko_seo');
        $tenant->domains()->where('is_primary', true)->update(['domain' => 'toko-seo.example.id']);
        TenantContext::set($tenant);

        try {
            $svc = new IndexNowService();
            $ref = new \ReflectionClass($svc);
            $host = $ref->getProperty('host');
            $host->setAccessible(true);
            $loc = $ref->getProperty('keyLocation');
            $loc->setAccessible(true);
            $this->assertSame('toko-seo.example.id', $host->getValue($svc));
            $this->assertSame('https://toko-seo.example.id/indexnow-key.txt', $loc->getValue($svc));
        } finally {
            TenantContext::clear();
        }
    }
}
