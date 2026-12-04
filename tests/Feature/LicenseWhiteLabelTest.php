<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\LicenseClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Aturan bisnis lisensi white label:
 * - 1 lisensi terikat 1 domain (domain lain ditolak).
 * - Heartbeat gagal dalam grace period tidak menghentikan verifikasi.
 * - Grace kedaluwarsa / pencabutan server menghapus lock.
 * - Aktivasi tercatat di audit log.
 * - Pindah domain = pairing ulang (gate web mengarah ke /__pair).
 */
class LicenseWhiteLabelTest extends TestCase
{
    use RefreshDatabase;

    private string $lockPath;

    private string $pubPath;

    private $privateKey;

    private LicenseClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lockPath = storage_path('app/testing-license.lock');
        $this->pubPath = sys_get_temp_dir().'/testing-marketplace-'.uniqid().'.pem';
        @unlink($this->lockPath);

        $res = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'config' => self::opensslCnf(),
        ]);
        $this->assertNotFalse($res, 'openssl_pkey_new gagal: '.(openssl_error_string() ?: 'unknown'));
        $this->assertTrue(
            openssl_pkey_export($res, $priv, null, ['config' => self::opensslCnf()]),
            'openssl_pkey_export gagal: '.(openssl_error_string() ?: 'unknown')
        );
        $details = openssl_pkey_get_details($res);
        file_put_contents($this->pubPath, $details['key']);
        $this->privateKey = openssl_pkey_get_private($priv);

        config(['license.public_key_path' => $this->pubPath, 'license.lock_file' => $this->lockPath]);
        $this->client = app(LicenseClient::class);
    }

    protected function tearDown(): void
    {
        @unlink($this->lockPath);
        @unlink($this->pubPath);
        parent::tearDown();
    }

    private const DOMAIN = 'toko-white.test';

    private function signedPayload(array $over = []): array
    {
        $data = array_merge([
            'domain' => self::DOMAIN,
            'installation_id' => 'inst-123',
            'expires_at' => date('Y-m-d H:i:s', time() + 86400 * 365),
        ], $over);
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        openssl_sign($json, $sig, $this->privateKey, OPENSSL_ALGO_SHA256);

        return ['data' => $data, 'signature' => base64_encode($sig)];
    }

    private function fakeMarketplace(array $activateOver = [], $heartbeat = ['ok' => true, 'status' => 'active']): void
    {
        Http::fake([
            'whitelabel.co.id/api/license/activate' => Http::response(
                ['activated' => true, 'signed_payload' => $this->signedPayload($activateOver)], 200
            ),
            'whitelabel.co.id/api/license/heartbeat' => $heartbeat instanceof \Exception
                ? fn () => throw $heartbeat
                : Http::response($heartbeat, $heartbeat === null ? 500 : 200),
        ]);
    }

    private function cacheKey(string $const): string
    {
        return (new \ReflectionClass(LicenseClient::class))->getConstant($const);
    }

    /**
     * Lokasi openssl.cnf (Windows/Laragon tidak mendaftarkannya otomatis).
     */
    private static function opensslCnf(): ?string
    {
        foreach ([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY).'/openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ] as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function test_aktivasi_audit_dan_satu_domain(): void
    {
        $this->fakeMarketplace();

        $this->post('http://'.self::DOMAIN.'/__pair', ['activation_key' => 'ABCD-1234-EFGH'])
            ->assertRedirect('/__pair/success');

        $this->assertFileExists($this->lockPath);
        $this->assertNotNull($this->client->verify(self::DOMAIN), 'Domain terpairing harus valid.');
        $this->assertNull($this->client->verify('toko-lain.test'), 'Domain lain tidak boleh memakai lisensi ini.');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'license.activate',
            'model_type' => 'license',
        ]);
        $this->assertInstanceOf(AuditLog::class, AuditLog::first());
    }

    public function test_outage_dalam_grace_tetap_valid(): void
    {
        // Stub sekali saja: Http::fake menumpuk stub (first-match wins),
        // jadi heartbeat 500 harus dipasang sejak awal.
        $this->fakeMarketplace([], null);
        $this->assertTrue($this->client->activate('ABCD-1234-EFGH', self::DOMAIN)['ok']);

        // Paksa percobaan heartbeat + server down (HTTP 500).
        Cache::forget($this->cacheKey('HEARTBEAT_KEY'));

        $this->assertNotNull($this->client->verify(self::DOMAIN), 'Dalam grace period lisensi tetap valid.');
        $this->assertFileExists($this->lockPath);
    }

    public function test_grace_kedaluwarsa_memblokir(): void
    {
        $this->fakeMarketplace([], null);
        $this->assertTrue($this->client->activate('ABCD-1234-EFGH', self::DOMAIN)['ok']);

        Cache::forget($this->cacheKey('HEARTBEAT_KEY'));
        Cache::put($this->cacheKey('GRACE_KEY'), time() - 8 * 86400, 86400 * 30);

        $this->assertNull($this->client->verify(self::DOMAIN), 'Grace kedaluwarsa harus memblokir.');
        $this->assertFileDoesNotExist($this->lockPath);
    }

    public function test_pencabutan_server_menghapus_lock(): void
    {
        $this->fakeMarketplace([], ['ok' => true, 'status' => 'revoked', 'action' => 'delete_license_file']);
        $this->assertTrue($this->client->activate('ABCD-1234-EFGH', self::DOMAIN)['ok']);

        Cache::forget($this->cacheKey('HEARTBEAT_KEY'));

        $this->assertNull($this->client->verify(self::DOMAIN));
        $this->assertFileDoesNotExist($this->lockPath);
    }

    public function test_pindah_domain_minta_pairing_ulang(): void
    {
        config(['license.dev_bypass' => false]);
        $this->fakeMarketplace();
        $this->assertTrue($this->client->activate('ABCD-1234-EFGH', self::DOMAIN)['ok']);

        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner@toko-white.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
        $this->actingAs($owner);

        // Lisensi valid → gate web lolos (tidak dilempar ke /__pair).
        $response = $this->get('http://'.self::DOMAIN.'/admin');
        $this->assertStringNotContainsString('/__pair', (string) $response->headers->get('Location'));

        // Simulasi pindah domain / lock hilang → wajib pairing ulang.
        $this->client->clearLock();
        $this->get('http://'.self::DOMAIN.'/admin')->assertRedirect('/__pair');
    }

    public function test_kadaluarsa_ditolak(): void
    {
        $this->fakeMarketplace(['expires_at' => date('Y-m-d H:i:s', time() - 3600)]);

        $result = $this->client->activate('ABCD-1234-EFGH', self::DOMAIN);
        $this->assertTrue($result['ok'], 'Aktivasi (penulisan lock) tetap ok.');
        $this->assertNull($this->client->verify(self::DOMAIN), 'Payload kedaluwarsa harus ditolak.');
    }

    public function test_normalisasi_domain_www_dan_port(): void
    {
        $this->assertSame('toko-white.test', LicenseClient::normalizeDomain('WWW.Toko-White.Test'));
        $this->assertSame('toko-white.test', LicenseClient::normalizeDomain('toko-white.test:8000'));
        $this->assertSame('staging.toko.test', LicenseClient::normalizeDomain('Staging.Toko.Test'));

        $this->fakeMarketplace();
        $this->assertTrue($this->client->activate('ABCD-1234-EFGH', self::DOMAIN)['ok']);

        // www ≡ apex: 1 lisensi berlaku dengan/tanpa www.
        $this->assertNotNull($this->client->verify('www.' . self::DOMAIN), 'www harus memakai lisensi yang sama.');
        // Subdomain lain = domain berbeda: ditolak.
        $this->assertNull($this->client->verify('staging.' . self::DOMAIN), 'Subdomain lain butuh lisensi sendiri.');
    }
}
