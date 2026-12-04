<?php

namespace Tests\Feature;

use App\Services\LicenseClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Gate lisensi untuk grup API: tanpa lisensi semua endpoint ditolak,
 * kecuali webhook pembayaran/marketplace.
 */
class ApiLicenseGateTest extends TestCase
{
    use RefreshDatabase;

    private function licenseTidakValid(): void
    {
        config(['license.dev_bypass' => false]);

        $this->mock(LicenseClient::class, function ($mock) {
            $mock->shouldReceive('verify')->andReturn(null);
        });
    }

    public function test_api_ditolak_saat_belum_pairing(): void
    {
        $this->licenseTidakValid();

        $this->getJson('/api/v1/user')
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_REQUIRED');
    }

    public function test_login_api_juga_ditolak_saat_belum_pairing(): void
    {
        $this->licenseTidakValid();

        $this->postJson('/api/v1/login', ['email' => 'a@b.test', 'password' => 'rahasia'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_REQUIRED');
    }

    public function test_api_lolos_gate_saat_lisensi_valid(): void
    {
        config(['license.dev_bypass' => false]);

        $this->mock(LicenseClient::class, function ($mock) {
            $mock->shouldReceive('verify')->andReturn([
                'domain' => 'localhost',
                'installation_id' => 'test-installation',
            ]);
        });

        // Lolos gate lisensi, lalu berhenti di auth:api (401) — bukan 403 lisensi.
        $this->getJson('/api/v1/user')->assertStatus(401);
    }

    public function test_webhook_pembayaran_tetap_diizinkan_tanpa_lisensi(): void
    {
        $this->licenseTidakValid();

        $response = $this->postJson('/api/v1/webhooks/test-provider', []);

        $this->assertNotSame(403, $response->status(), 'Webhook tidak boleh diblokir gate lisensi.');
        $this->assertNotSame('LICENSE_REQUIRED', $response->json('code'));
    }
}
