<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Tenant;
use App\Support\Saas\TenantContext;

class ProvisioningTest extends SaasTestCase
{
    public function test_registration_creates_pending_tenant(): void
    {
        $tenant = $this->makeTenant('toko_reg');
        // QUEUE_CONNECTION=sync di testing: job jalan inline → ACTIVE.
        $this->assertEquals('active', $tenant->fresh()->status);
        $this->assertNotNull($tenant->fresh()->provisioned_at);
    }

    public function test_invalid_slug_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\Saas\TenantProvisioner::class)->createTenant('X', 'Slug-Buruk!', 'x@test.local', 'starter');
    }

    public function test_duplicate_slug_rejected(): void
    {
        $this->makeTenant('toko_dup');
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\Saas\TenantProvisioner::class)->createTenant('Y', 'toko_dup', 'y@test.local', 'starter');
    }

    public function test_database_credentials_encrypted_at_rest(): void
    {
        $tenant = $this->makeTenant('toko_enc');
        $raw = \Illuminate\Support\Facades\DB::connection('central')->table('tenants')->where('id', $tenant->getKey())->first();
        $this->assertStringNotContainsString('rt_', (string) $raw->database_username_enc);
        $this->assertStringNotContainsString('rt_', (string) $raw->database_password_enc);
        $dec = \Illuminate\Support\Facades\Crypt::decryptString($raw->database_password_enc);
        $this->assertNotEmpty($dec);
    }

    public function test_owner_account_created_in_tenant_db(): void
    {
        $tenant = $this->makeTenant('toko_owner');
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $this->assertTrue(\Illuminate\Support\Facades\DB::connection('tenant')->table('users')->where('email', 'toko_owner@test.local')->exists());
            $this->assertTrue(\Illuminate\Support\Facades\DB::connection('tenant')->table('outlets')->exists());
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_provisioning_logs_do_not_leak_passwords(): void
    {
        $tenant = $this->makeTenant('toko_log');
        $logs = \App\Models\Saas\TenantProvisioningLog::whereHas('job', fn ($q) => $q)->get();
        $plain = \Illuminate\Support\Facades\Crypt::decryptString($tenant->fresh()->database_password_enc);
        foreach ($logs as $log) {
            $this->assertStringNotContainsString($plain, (string) $log->detail);
        }
    }

    public function test_provisioning_failure_never_activates_tenant(): void
    {
        // Simulasi kegagalan: identifier database tidak aman → checkIdentifier
        // melempar sebelum CREATE; tenant tetap pending, job failed, DB dibersihkan.
        $tenant = \App\Models\Saas\Tenant::create([
            'company_name' => 'Gagal', 'slug' => 'toko_fail',
            'database_name' => 'not-a-valid`name',
            'database_username_enc' => \Illuminate\Support\Facades\Crypt::encryptString('rt_x_user'),
            'database_password_enc' => \Illuminate\Support\Facades\Crypt::encryptString('secret'),
            'status' => 'pending', 'subscription_status' => 'trial',
        ]);
        $job = \App\Models\Saas\TenantProvisioningJob::create(['tenant_id' => $tenant->getKey(), 'status' => 'queued']);

        try {
            app(\App\Services\Saas\TenantProvisioner::class)->provision($tenant->getKey(), $job->getKey());
            $this->fail('Provisioning seharusnya melempar.');
        } catch (\Throwable) {
        }
        $this->assertEquals('pending', $tenant->fresh()->status);
        $this->assertEquals('failed', $job->fresh()->status);
        $this->assertNotEmpty($job->fresh()->last_error);
    }

    public function test_queue_job_restores_central_context(): void
    {
        $this->makeTenant('toko_ctx');
        $this->assertNull(TenantContext::get());
        $this->assertEquals('sqlite', config('database.default'));
    }
}
