<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\ProductPlan;
use App\Services\Saas\PlanAlertService;
use App\Services\Saas\TenantPlanService;

class PlanAlertTest extends SaasTestCase
{
    public function test_plan_subscribe_upgrade_downgrade_cancel_dispatch_notifications(): void
    {
        $tenant = $this->makeTenant('toko_alert_change');
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update(['trial_days' => 0]);

        $svc->subscribe($tenant, 'pos-retail', 'starter', 'monthly', null, null, false);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'plan.upgraded', 'channel' => 'in_app',
        ], 'central');
        $first = \App\Models\Saas\SaasNotification::where('tenant_id', $tenant->getKey())
            ->where('event', 'plan.upgraded')->latest('id')->firstOrFail();
        $this->assertSame('pos-retail', $first->payload['product_slug'] ?? null);
        $this->assertSame('starter', $first->payload['plan_slug'] ?? null);

        $svc->changePlan($tenant, 'pos-retail', 'pro', 'monthly', null, null);
        $this->assertSame(2, \App\Models\Saas\SaasNotification::where('tenant_id', $tenant->getKey())
            ->where('event', 'plan.upgraded')->where('channel', 'in_app')->count());
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'plan.upgraded', 'channel' => 'email',
        ], 'central');

        $svc->changePlan($tenant, 'pos-retail', 'starter', 'monthly', null, null);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'plan.downgraded', 'channel' => 'in_app',
        ], 'central');

        $svc->cancel($tenant, 'pos-retail', null);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'plan.cancelled', 'channel' => 'in_app',
        ], 'central');
    }

    public function test_quota_approach_and_reached_alerts_are_deduplicated(): void
    {
        $tenant = $this->makeTenant('toko_alert_quota');
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update([
            'trial_days' => 0, 'max_transactions_monthly' => 5, 'soft_limit_percent' => 80,
        ]);
        $svc->subscribe($tenant, 'pos-retail', 'starter', 'monthly', null, null, false);

        $alerts = app(PlanAlertService::class);
        $svc->recordUsage($tenant, 'pos-retail', 'transactions', 4);
        $fired = $alerts->checkProductQuota($tenant, 'pos-retail');
        $events = array_column($fired, 'event');
        $this->assertContains('plan.limit_approached', $events);
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'plan.limit_approached',
            'channel' => 'in_app',
        ], 'central');
        // Dedupe: panggilan kedua pada periode/status sama tidak mengirim ulang.
        $this->assertSame([], $alerts->checkProductQuota($tenant, 'pos-retail'));
        $this->assertSame(1, \App\Models\Saas\SaasNotification::where('tenant_id', $tenant->getKey())
            ->where('event', 'plan.limit_approached')->where('channel', 'in_app')->count());

        $svc->recordUsage($tenant, 'pos-retail', 'transactions', 5);
        $firedHard = $alerts->checkProductQuota($tenant, 'pos-retail');
        $this->assertContains('plan.limit_reached', array_column($firedHard, 'event'));
        $this->assertDatabaseHas('saas_notifications', [
            'tenant_id' => $tenant->getKey(), 'event' => 'plan.limit_reached', 'channel' => 'email',
        ], 'central');

        // API quota direct path.
        $this->assertSame('plan.limit_approached', $alerts->checkApiQuota($tenant, 8, 10)['event'] ?? null);
        $this->assertSame('plan.limit_reached', $alerts->checkApiQuota($tenant, 10, 10)['event'] ?? null);
        $this->assertNull($alerts->checkApiQuota($tenant, 10, 10));
    }
}
