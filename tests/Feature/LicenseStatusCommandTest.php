<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseStatusCommandTest extends TestCase
{
    use RefreshDatabase;

    private function lockKosong(): string
    {
        $path = storage_path('framework/testing/license-status-none.lock');
        @unlink($path);
        config(['license.lock_file' => $path]);

        return $path;
    }

    public function test_lapor_belum_terpasang_saat_lock_tidak_ada(): void
    {
        $this->lockKosong();

        $this->artisan('license:status', ['--domain' => 'contoh.test'])
            ->expectsOutputToContain('BELUM TERPASANG')
            ->assertExitCode(1);
    }

    public function test_output_json_bisa_dipakai_monitoring(): void
    {
        $this->lockKosong();

        $this->artisan('license:status', ['--domain' => 'contoh.test', '--json' => true])
            ->expectsOutputToContain('"status": "unpaired"')
            ->assertExitCode(1);
    }

    public function test_domain_diambil_dari_app_url_bila_tidak_diisi(): void
    {
        $this->lockKosong();
        config(['app.url' => 'https://toko-contoh.com']);

        $this->artisan('license:status')
            ->expectsOutputToContain('toko-contoh.com')
            ->assertExitCode(1);
    }
}
