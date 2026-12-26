<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\ProductPlan;
use App\Services\Saas\TenantPlanService;

class PlanTemplateTest extends SaasTestCase
{
    public function test_default_product_plans_use_industry_specific_feature_templates(): void
    {
        $svc = app(TenantPlanService::class);
        $svc->ensureDefaults();

        $starter = fn ($slug) => ProductPlan::where('product_slug', $slug)->where('slug', 'starter')->firstOrFail()->features;
        $this->assertContains('meja', $starter('pos-resto'));
        $this->assertContains('kitchen-display', $starter('pos-resto'));
        $this->assertContains('work-order', $starter('pos-bengkel'));
        $this->assertContains('booking-servis', $starter('pos-bengkel'));
        $this->assertContains('tahap-proses', $starter('pos-laundry'));
        $this->assertContains('tracking-pelanggan', $starter('pos-laundry'));
        $this->assertContains('batch-fefo', $starter('pos-apotek'));
        $this->assertContains('interaksi-obat', $starter('pos-apotek'));
        $this->assertContains('kasir', $starter('pos-retail'));

        $pro = ProductPlan::where('product_slug', 'pos-resto')->where('slug', 'pro')->firstOrFail()->features;
        $this->assertContains('multi-cabang', $pro);
        $this->assertContains('api', $pro);
        $business = ProductPlan::where('product_slug', 'pos-apotek')->where('slug', 'business')->firstOrFail()->features;
        $this->assertContains('white-label', $business);
        $this->assertContains('priority-support', $business);

        $templates = $svc->featureTemplates();
        foreach (['pos-retail', 'pos-resto', 'pos-bengkel', 'pos-laundry', 'pos-apotek'] as $slug) {
            $this->assertArrayHasKey($slug, $templates);
            $this->assertNotEmpty($templates[$slug]);
        }

        // Katalog admin menampilkan paket dengan fitur template tersimpan.
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/product-plans')->assertOk()
            ->assertSee('RestO Starter', false)->assertSee('Apotek Starter', false);
    }
}
