<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\PlanAddon;
use App\Models\Saas\ProductInvoiceItem;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\TenantPlanService;
use App\Services\Saas\WalletService;
use Illuminate\Validation\ValidationException;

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

    public function test_recurring_product_invoice_bills_capped_overage_and_is_idempotent(): void
    {
        $tenant = $this->makeTenant('toko_ovbill');
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update([
            'trial_days' => 0, 'max_transactions_monthly' => 5,
            'overage_transaction_price' => 1000, 'max_overage_amount' => 3000,
            'soft_limit_percent' => 80,
        ]);
        $res = $svc->subscribe($tenant, 'pos-retail', 'starter', 'monthly', null, null, false);
        $sub = ProductSubscription::findOrFail($res['subscription']->getKey());
        $sub->update(['current_period_ends_at' => now()->addDay()]);
        $ends = $sub->fresh()->current_period_ends_at->format('Y-m-d');
        $svc->recordUsage($tenant, 'pos-retail', 'transactions', 8);

        $stats = $svc->processLifecycle();
        $this->assertGreaterThanOrEqual(1, $stats['product_recurring_invoices']);
        $periodKey = 'product:'.$sub->getKey().':'.$ends.':monthly';
        $invoice = SubscriptionInvoice::where('period_key', $periodKey)->firstOrFail();
        // Base 99.000 + overage 3 x 1.000 (spend cap 3.000) = 102.000.
        $this->assertSame(102000, (int) $invoice->amount);
        $overageItem = ProductInvoiceItem::where('subscription_invoice_id', $invoice->getKey())
            ->where('item_type', 'overage')->firstOrFail();
        $this->assertSame(3, (int) $overageItem->quantity);
        $this->assertSame(1000, (int) $overageItem->unit_price);
        $this->assertSame(3000, (int) $overageItem->amount);
        $this->assertSame(3000, $overageItem->metadata['spend_cap'] ?? null);

        // Idempoten: proses ulang tidak membuat invoice ganda untuk periode sama.
        $svc->processLifecycle();
        $this->assertSame(1, SubscriptionInvoice::where('period_key', $periodKey)->count());
    }

    public function test_self_service_addon_topup_purchase_from_wallet_extends_quota(): void
    {
        $tenant = $this->makeTenant('toko_topup');
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update([
            'trial_days' => 0, 'max_transactions_monthly' => 5,
        ]);
        $svc->subscribe($tenant, 'pos-retail', 'starter', 'monthly', null, null, false);
        PlanAddon::create([
            'code' => 'topup-tx-100', 'name' => 'Top-up 100 transaksi',
            'feature_key' => 'max_transactions_monthly', 'limit_value' => '100',
            'price_monthly' => 50000, 'price_quarterly' => 150000, 'price_yearly' => 500000, 'active' => true,
        ]);
        $wallets = app(WalletService::class);
        $wallets->credit($tenant, 60000, 'topup', null, null);

        $result = $svc->purchaseAddon($tenant, 'topup-tx-100', 'monthly');
        $this->assertSame('paid', $result['invoice']->status);
        $this->assertSame(50000, (int) $result['invoice']->amount);
        $this->assertSame(10000, $wallets->balance($tenant));
        $this->assertTrue($result['addon']->isActive());
        $this->assertNotNull($result['addon']->expires_at);
        $this->assertSame(105, app(EntitlementService::class)->transactionCap($tenant));
        $this->assertDatabaseHas('product_invoice_items', [
            'subscription_invoice_id' => $result['invoice']->getKey(), 'item_type' => 'addon', 'amount' => 50000,
        ], 'central');
        $this->assertDatabaseHas('saas_audit_logs', [
            'tenant_id' => $tenant->getKey(), 'action' => 'tenant.addon_purchased',
        ], 'central');

        // Saldo kurang: ditolak sebelum invoice/addon berubah.
        $beforeInvoices = SubscriptionInvoice::where('tenant_id', $tenant->getKey())->count();
        try {
            $svc->purchaseAddon($tenant, 'topup-tx-100', 'monthly');
            $this->fail('Pembelian seharusnya ditolak karena saldo kurang.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Saldo wallet tidak cukup', $e->getMessage());
        }
        $this->assertSame(10000, $wallets->balance($tenant));
        $this->assertSame($beforeInvoices, SubscriptionInvoice::where('tenant_id', $tenant->getKey())->count());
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
