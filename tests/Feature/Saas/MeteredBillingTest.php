<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\ProductPlan;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\TenantPlanService;

class MeteredBillingTest extends SaasTestCase
{
    public function test_transaction_overage_allowed_within_spend_cap_then_hard_blocked(): void
    {
        $tenant = $this->makeTenant('toko_metered');
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update([
            'trial_days' => 0,
            'max_transactions_monthly' => 5,
            'overage_transaction_price' => 1000,
            'max_overage_amount' => 3000,
            'soft_limit_percent' => 80,
        ]);
        $svc->subscribe($tenant, 'pos-retail', 'starter', 'monthly', null, null, false);

        $ent = app(EntitlementService::class);
        // Di bawah kuota: bebas.
        $d4 = $ent->transactionOverageDecision($tenant, 4);
        $this->assertTrue($d4['allowed']);
        $this->assertSame(0, $d4['over_limit_units']);
        $this->assertFalse($d4['spend_cap_reached']);

        // Tepat di kuota (5): transaksi berikutnya (ke-6) = overage 1 x 1.000 <= 3.000 -> boleh.
        $d5 = $ent->transactionOverageDecision($tenant, 5);
        $this->assertTrue($d5['allowed']);
        $this->assertSame(1000, $d5['overage_price']);
        $this->assertSame(3000, $d5['spend_cap']);

        // Used 7 -> berikutnya (ke-8) overage 3 x 1.000 = 3.000 <= cap -> masih boleh.
        $d7 = $ent->transactionOverageDecision($tenant, 7);
        $this->assertTrue($d7['allowed']);
        $this->assertSame(2000, $d7['overage_estimate']);

        // Used 8 -> berikutnya (ke-9) overage 4 x 1.000 = 4.000 > cap 3.000 -> hard block.
        $d8 = $ent->transactionOverageDecision($tenant, 8);
        $this->assertFalse($d8['allowed']);
        $this->assertTrue($d8['spend_cap_reached']);
        $this->assertSame(3000, $d8['overage_estimate']);

        // Ringkasan kuota memuat spend cap + estimasi overage.
        $svc->recordUsage($tenant, 'pos-retail', 'transactions', 8);
        $summary = $svc->quotaSummary($tenant, 'pos-retail');
        $this->assertSame(3000, $summary['spend_cap']);
        $this->assertTrue($summary['spend_cap_reached']);
        $this->assertSame(3000, $summary['estimated_overage_total']);
        $txMetric = collect($summary['metrics'])->firstWhere('metric_key', 'transactions');
        $this->assertSame('hard', $txMetric['status']);
        $this->assertSame(3000, $txMetric['overage_estimate']);
    }

    public function test_without_spend_cap_plan_remains_hard_blocked_at_quota(): void
    {
        $tenant = $this->makeTenant('toko_metered_hard');
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update([
            'trial_days' => 0, 'max_transactions_monthly' => 5,
            'overage_transaction_price' => 1000, 'max_overage_amount' => null,
        ]);
        $svc->subscribe($tenant, 'pos-retail', 'starter', 'monthly', null, null, false);

        $decision = app(EntitlementService::class)->transactionOverageDecision($tenant, 5);
        $this->assertFalse($decision['allowed']);
        $this->assertNull($decision['spend_cap']);
        $this->assertFalse($decision['spend_cap_reached']);
    }
}
