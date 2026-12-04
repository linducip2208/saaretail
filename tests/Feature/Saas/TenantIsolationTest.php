<?php

namespace Tests\Feature\Saas;

use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;

class TenantIsolationTest extends SaasTestCase
{
    public function test_tenant_a_cannot_see_tenant_b_data(): void
    {
        $a = $this->makeTenant('tenant_aa');
        $b = $this->makeTenant('tenant_bb');
        /** @var TenantDatabaseManager $db */
        $db = app(TenantDatabaseManager::class);

        $db->useTenant($a->fresh());
        $outletA = DB::connection('tenant')->table('outlets')->value('id');
        DB::connection('tenant')->table('products')->insert([
            'name' => 'Produk A Rahasia', 'slug' => 'produk-a-rahasia', 'sku' => 'SKU-A-RAHASIA',
            'outlet_id' => $outletA, 'selling_price' => 1000,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $db->restoreCentral();

        $db->useTenant($b->fresh());
        try {
            $this->assertFalse(DB::connection('tenant')->table('products')->where('name', 'Produk A Rahasia')->exists());
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_arbitrary_tenant_id_param_is_ignored(): void
    {
        // Tidak ada mekanisme tenant_id dari client; host central = konteks central.
        $response = $this->get('/daftar?tenant_id=zzz');
        $response->assertOk();
        $this->assertNull(\App\Support\Saas\TenantContext::get());
    }

    public function test_tenant_resolution_via_header_for_api(): void
    {
        $tenant = $this->makeTenant('tenant_hdr');
        $domain = \App\Models\Saas\TenantDomain::where('tenant_id', $tenant->getKey())->where('is_primary', true)->value('domain');
        $this->assertNotEmpty($domain);

        // Header untuk klien tepercaya pada endpoint API publik brand-less:
        // gunakan webhook-style check — header valid tidak error 500.
        $response = $this->withHeaders(['X-Tenant-Slug' => 'tenant_hdr'])->get('/daftar');
        $response->assertOk();
    }

    public function test_cross_tenant_outlet_access_prevented_by_connection(): void
    {
        $a = $this->makeTenant('tenant_ca');
        $b = $this->makeTenant('tenant_cb');
        $db = app(TenantDatabaseManager::class);

        $db->useTenant($a->fresh());
        $outletA = DB::connection('tenant')->table('outlets')->value('name');
        $db->restoreCentral();

        $db->useTenant($b->fresh());
        try {
            // Outlet milik A tidak ada di database B (nama unik per tenant).
            $this->assertFalse(DB::connection('tenant')->table('outlets')->where('name', $outletA)->exists());
        } finally {
            $db->restoreCentral();
        }
    }
}
