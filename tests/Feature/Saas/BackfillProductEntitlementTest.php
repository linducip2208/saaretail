<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\TenantProductEntitlement;
use App\Services\Saas\EntitlementService;

class BackfillProductEntitlementTest extends SaasTestCase
{
    public function test_backfill_registers_legacy_product_tenant_and_grants_retail_entitlement(): void
    {
        $tenant = $this->makeTenant('toko_bf');
        $retail = Product::where('slug', 'pos-retail')->firstOrFail();

        // Simulasikan tenant lama sebelum registry/entitlement tersedia di DB central.
        ProductTenant::where('tenant_id', $tenant->getKey())->delete();
        TenantProductEntitlement::where('tenant_id', $tenant->getKey())->delete();
        $this->assertFalse(app(EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-retail'));

        $this->artisan('saas:product-tenants:backfill', ['--tenant' => 'toko_bf'])->assertSuccessful();

        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $retail->getKey())->firstOrFail();
        $this->assertSame('active', $pt->status);
        $this->assertTrue((bool) ($pt->metadata['legacy_shared_company_db'] ?? false));

        $ent = TenantProductEntitlement::where('tenant_id', $tenant->getKey())
            ->where('product_id', $retail->getKey())->firstOrFail();
        $this->assertSame('enabled', $ent->status);
        $this->assertSame('trial', $ent->source);
        $this->assertTrue(app(EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-retail'));
    }
}
