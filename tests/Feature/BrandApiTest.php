<?php

namespace Tests\Feature;

use App\Services\LicenseClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Endpoint brand publik untuk aplikasi Flutter.
 */
class BrandApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_api_publik_tanpa_auth(): void
    {
        $response = $this->getJson('/api/v1/brand')->assertOk();

        $data = $response->json('data');
        $this->assertIsArray($data);
        foreach (['business_name', 'logo_url', 'primary_color', 'contact_email', 'whatsapp'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $raw = json_encode($response->json());
        foreach (['activation_key', 'signed_payload', 'signature', 'license.lock'] as $needle) {
            $this->assertStringNotContainsString($needle, (string) $raw);
        }
    }

    public function test_brand_api_ditolak_tanpa_lisensi(): void
    {
        config(['license.dev_bypass' => false]);
        $this->mock(LicenseClient::class, function ($mock) {
            $mock->shouldReceive('verify')->andReturn(null);
        });

        $this->getJson('/api/v1/brand')
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_REQUIRED');
    }

    public function test_brand_api_lolos_dengan_lisensi_valid(): void
    {
        config(['license.dev_bypass' => false]);
        $this->mock(LicenseClient::class, function ($mock) {
            $mock->shouldReceive('verify')->andReturn([
                'domain' => 'localhost',
                'installation_id' => 'test-installation',
            ]);
        });

        $this->getJson('/api/v1/brand')->assertOk()->assertJsonPath('data.business_name', config('app.name'));
    }
}
