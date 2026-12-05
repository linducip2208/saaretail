<?php

namespace Tests\Feature\Saas;

use App\Exceptions\Saas\QuotaExceededException;
use App\Models\Order;
use App\Services\Saas\EntitlementService;
use App\Support\Saas\TenantContext;

class UsageEntitlementTest extends SaasTestCase
{
    public function test_collect_usage_snapshots_four_metrics(): void
    {
        $tenant = $this->makeTenant('toko_usage');
        $this->artisan('saas:collect-usage', ['--tenant' => 'toko_usage'])
            ->assertSuccessful();
        foreach (['users', 'outlets', 'transactions_monthly', 'storage_mb'] as $key) {
            $this->assertTrue(
                \App\Models\Saas\UsageMetric::where('tenant_id', $tenant->getKey())
                    ->where('metric_key', $key)
                    ->whereDate('period', now()->startOfMonth()->toDateString())
                    ->exists(),
                "metric {$key} tidak tersimpan."
            );
        }
        // Idempoten: jalan kedua tidak menambah baris.
        $before = \App\Models\Saas\UsageMetric::where('tenant_id', $tenant->getKey())->count();
        $this->artisan('saas:collect-usage', ['--tenant' => 'toko_usage'])->assertSuccessful();
        $this->assertSame($before, \App\Models\Saas\UsageMetric::where('tenant_id', $tenant->getKey())->count());
    }

    public function test_transaction_cap_blocks_checkout_at_limit(): void
    {
        $tenant = $this->makeTenant('toko_cap');
        $tenant->activeSubscription->plan()->update(['max_transactions_monthly' => 1]);
        TenantContext::set($tenant->fresh());
        try {
            $ent = app(EntitlementService::class);
            $this->assertSame(0, $ent->monthlyOrderCount($tenant->fresh()));
            Order::factory()->create();
            $this->assertSame(1, $ent->monthlyOrderCount($tenant->fresh()));
            try {
                app(\App\Services\CheckoutService::class)->checkout(['outlet_id' => 1], 1);
                $this->fail('checkout seharusnya ditolak kuota.');
            } catch (QuotaExceededException $e) {
                $this->assertSame(402, $e->getStatusCode());
                $this->assertSame(QuotaExceededException::TRANSACTION, $e->quotaCode);
            }
        } finally {
            TenantContext::clear();
        }
    }

    public function test_unlimited_plan_never_blocks(): void
    {
        $tenant = $this->makeTenant('toko_unlim');
        $tenant->activeSubscription->plan()->update(['max_transactions_monthly' => null]);
        TenantContext::set($tenant->fresh());
        try {
            Order::factory()->count(3)->create();
            // Tidak melempar walau sudah ada transaksi.
            app(EntitlementService::class)->assertTransactionAllowed($tenant->fresh());
            $this->assertTrue(true);
        } finally {
            TenantContext::clear();
        }
    }

    public function test_storage_cap_zero_blocks_any_upload(): void
    {
        $tenant = $this->makeTenant('toko_disk');
        $tenant->activeSubscription->plan()->update(['max_storage_mb' => 0]);
        $t = $tenant->fresh();
        $this->expectException(QuotaExceededException::class);
        try {
            app(EntitlementService::class)->assertStorageAllowed($t, 1024);
        } catch (QuotaExceededException $e) {
            $this->assertSame(QuotaExceededException::STORAGE, $e->quotaCode);
            throw $e;
        }
    }

    public function test_null_storage_cap_passes(): void
    {
        $tenant = $this->makeTenant('toko_diskfree');
        $tenant->activeSubscription->plan()->update(['max_storage_mb' => null]);
        app(EntitlementService::class)->assertStorageAllowed($tenant->fresh(), 999999999);
        $this->assertTrue(true);
    }
}
