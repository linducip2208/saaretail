<?php

namespace Tests\Feature\Saas;

class LaunchCheckTest extends SaasTestCase
{
    public function test_launch_check_passes_in_test_env(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $this->artisan('saas:launch-check')->assertSuccessful();
    }

    public function test_launch_check_json_reports_zero_fail(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $this->artisan('saas:launch-check', ['--json' => true])->assertSuccessful();
    }

    public function test_register_rejects_bad_slug(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $this->post('/daftar', [
            'company_name' => 'Toko X', 'slug' => 'Slug Buruk!',
            'owner_name' => 'Budi', 'owner_email' => 'budi@test.local',
            'password' => 'password123', 'plan_slug' => 'starter',
        ])->assertSessionHasErrors('slug');

        $this->post('/daftar', [
            'company_name' => 'Toko X', 'slug' => 'TOKO_UPPER',
            'owner_name' => 'Budi', 'owner_email' => 'budi2@test.local',
            'password' => 'password123', 'plan_slug' => 'starter',
        ])->assertSessionHasNoErrors(); // dinormalisasi ke lowercase oleh controller
    }
}
