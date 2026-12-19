<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Plan;
use App\Models\Saas\PlanAddon;
use App\Models\Saas\ProductPlan;

class PricingAdminUiTest extends SaasTestCase
{
    public function test_admin_can_edit_all_product_plan_fields_and_landing_reflects_price(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        app(\App\Services\Saas\TenantPlanService::class)->ensureDefaults();
        $super = $this->makeSuperadmin();
        $plan = ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->firstOrFail();

        $this->actingAs($super, 'saas')->get(route('saas.product-plans'))->assertOk()
            ->assertSee('Edit Plan', false)
            ->assertSee('name="price_quarterly"', false)
            ->assertSee('name="max_devices_per_outlet"', false)
            ->assertSee('name="features"', false);

        $this->actingAs($super, 'saas')->patch(route('saas.product-plans.update', $plan->getKey()), [
            'product_slug' => 'pos-retail', 'slug' => 'starter', 'name' => 'Retail Starter Edited',
            'description' => 'Deskripsi plan hasil edit admin.',
            'price_monthly' => 111000, 'price_quarterly' => 300000, 'price_yearly' => 1000000,
            'extra_outlet_price_monthly' => 51000, 'extra_outlet_price_quarterly' => 150000, 'extra_outlet_price_yearly' => 500000,
            'included_outlets' => 2, 'max_users_per_outlet' => 4, 'max_devices_per_outlet' => 3,
            'max_transactions_monthly' => 4000, 'max_storage_mb' => 2048, 'api_quota_monthly' => 20000,
            'trial_days' => 10, 'grace_days' => 5, 'sort_order' => 7,
            'features' => 'kasir, laporan-dasar, multi-cabang', 'active' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $plan->refresh();
        $this->assertSame('Retail Starter Edited', $plan->name);
        $this->assertSame('Deskripsi plan hasil edit admin.', $plan->description);
        $this->assertSame(111000, (int) $plan->price_monthly);
        $this->assertSame(300000, (int) $plan->price_quarterly);
        $this->assertSame(1000000, (int) $plan->price_yearly);
        $this->assertSame(51000, (int) $plan->extra_outlet_price_monthly);
        $this->assertSame(150000, (int) $plan->extra_outlet_price_quarterly);
        $this->assertSame(500000, (int) $plan->extra_outlet_price_yearly);
        $this->assertSame(2, (int) $plan->included_outlets);
        $this->assertSame(4, (int) $plan->max_users_per_outlet);
        $this->assertSame(3, (int) $plan->max_devices_per_outlet);
        $this->assertSame(4000, (int) $plan->max_transactions_monthly);
        $this->assertSame(2048, (int) $plan->max_storage_mb);
        $this->assertSame(20000, (int) $plan->api_quota_monthly);
        $this->assertSame(10, (int) $plan->trial_days);
        $this->assertSame(5, (int) $plan->grace_days);
        $this->assertSame(7, (int) $plan->sort_order);
        $this->assertSame(['kasir', 'laporan-dasar', 'multi-cabang'], $plan->features);
        $this->assertTrue($plan->active);

        // Landing publik membaca harga & deskripsi dari katalog yang baru diedit.
        auth('saas')->logout();
        $this->get('/harga/pos-retail')->assertOk()->assertSee('Rp111.000', false);
    }

    public function test_admin_can_edit_addon_price_scope_and_plan(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();
        $addon = PlanAddon::where('code', 'additional_outlet')->firstOrFail();
        $plan = Plan::where('slug', 'starter')->firstOrFail();

        $this->actingAs($super, 'saas')->get(route('saas.plans'))->assertOk()
            ->assertSee('Edit Add-on', false)
            ->assertSee('name="price_quarterly"', false)
            ->assertSee('name="price_yearly"', false);

        $this->actingAs($super, 'saas')->patch(route('saas.plans.addons.update', $addon->getKey()), [
            'name' => 'Extra Outlet Edited', 'plan_id' => $plan->getKey(), 'product_slug' => 'pos-retail',
            'feature_key' => 'max_outlets', 'limit_value' => '2', 'description' => 'Tambahan outlet edited',
            'price_monthly' => 50000, 'price_quarterly' => 140000, 'price_yearly' => 500000, 'active' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $addon->refresh();
        $this->assertSame('Extra Outlet Edited', $addon->name);
        $this->assertSame($plan->getKey(), (int) $addon->plan_id);
        $this->assertSame('pos-retail', $addon->product_slug);
        $this->assertSame('2', $addon->limit_value);
        $this->assertSame(50000, (int) $addon->price_monthly);
        $this->assertSame(140000, (int) $addon->price_quarterly);
        $this->assertSame(500000, (int) $addon->price_yearly);
        $this->assertTrue($addon->active);

        // Landing produk menampilkan harga & nama hasil edit.
        auth('saas')->logout();
        $this->get('/harga/pos-retail')->assertOk()
            ->assertSee('Extra Outlet Edited', false)
            ->assertSee('Rp50.000/bln', false);
    }

    public function test_pricing_edit_requires_plans_manage_permission(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        app(\App\Services\Saas\TenantPlanService::class)->ensureDefaults();
        $role = \App\Models\Saas\SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = \App\Models\Saas\SaasUser::create([
            'name' => 'Viewer', 'email' => 'pricingviewer@test.local', 'password' => 'password123',
            'saas_role_id' => $role->getKey(), 'active' => true,
        ]);
        $plan = ProductPlan::firstOrFail();
        $addon = PlanAddon::firstOrFail();

        $this->actingAs($viewer, 'saas')->patch(route('saas.product-plans.update', $plan->getKey()), [
            'product_slug' => $plan->product_slug, 'slug' => $plan->slug, 'name' => 'Hack',
            'price_monthly' => 1, 'included_outlets' => 1,
        ])->assertForbidden();
        $this->actingAs($viewer, 'saas')->patch(route('saas.plans.addons.update', $addon->getKey()), [
            'name' => 'Hack', 'feature_key' => 'x', 'price_monthly' => 1,
        ])->assertForbidden();
    }
}
