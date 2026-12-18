<?php

namespace Tests\Feature\Saas;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\Permission;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\Saas\GlobalUser as CentralGlobalUser;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Saas\TenantDatabaseManager;
use App\Support\Saas\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Lokasi fisik (gudang/work area), snapshot alamat historis, dan RBAC industri tenant.
 */
class LocationHistoryAndRbacTest extends SaasTestCase
{
    private function tenantOwner(string $slug, string $email = 'owner@tenant.test'): Tenant
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'Owner', 'email' => $email, 'password' => bcrypt('password'),
                    'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
        if (! CentralGlobalUser::where('email', $email)->exists()) {
            CentralGlobalUser::create(['name' => 'Owner', 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        }
        $global = CentralGlobalUser::where('email', $email)->firstOrFail();
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
            ['role' => 'owner', 'active' => true, 'accepted_at' => now()]
        );

        return $tenant;
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_warehouse_crud_workspace_and_core_api(): void
    {
        $tenant = $this->makeTenant('toko_gudang');
        $tenant->activeSubscription->plan->update(['max_outlets' => 5]);
        $this->tenantOwner('toko_gudang', 'gudang@tenant.test');
        $this->loginTenant('toko_gudang', 'gudang@tenant.test');

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outlet = Outlet::firstOrFail();
            $outlet->update([
                'address' => 'Jl. Gudang Lama No. 1', 'province' => 'Jawa Barat', 'city' => 'Bekasi',
                'district' => 'Bekasi Barat', 'postal_code' => '17133', 'timezone' => 'Asia/Jakarta',
            ]);
            $outletId = $outlet->getKey();
            $outletName = $outlet->name;
        } finally {
            $db->restoreCentral();
        }

        $this->post(route('workspace.warehouses.store'), [
            'outlet_id' => $outletId, 'name' => 'Gudang Utama', 'code' => 'GDG-01',
            'type' => 'warehouse', 'address' => 'Jl. Industri Blok B', 'location_notes' => 'Rak A-C',
        ])->assertSessionHas('success');
        $this->assertTrue(\App\Models\Saas\SaasAuditLog::where('action', 'company.warehouse_created')->exists());

        $db->useTenant($tenant->fresh());
        try {
            $w = Warehouse::where('code', 'GDG-01')->firstOrFail();
            $this->assertSame('warehouse', $w->type);
            $this->assertSame('Gudang Utama', $w->name);
            $this->assertSame('Rak A-C', $w->location_notes);
            $this->assertSame($outletId, (int) $w->outlet_id);
        } finally {
            $db->restoreCentral();
        }

        $login = $this->postJson('/api/v1/login', ['email' => 'gudang@tenant.test', 'password' => 'password'])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('token'), 'X-Tenant-Slug' => 'toko_gudang'];
        $this->withHeaders($headers)->getJson('/api/core/v1/warehouses')->assertOk()
            ->assertJsonFragment(['code' => 'GDG-01', 'type' => 'warehouse', 'outlet_name' => $outletName]);
    }

    public function test_historical_address_snapshots_survive_outlet_and_company_changes(): void
    {
        $tenant = $this->makeTenant('toko_histori');
        $tenant->update([
            'company_name' => 'PT Histori Lama', 'legal_name' => 'PT Histori Lama Tbk',
            'tax_id' => '01.111.222.3-444.000', 'address' => 'Jl. Perusahaan Lama 1', 'timezone' => 'Asia/Jakarta',
        ]);
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outlet = Outlet::firstOrFail();
            $outlet->update([
                'name' => 'Cabang Lama', 'address' => 'Jl. Cabang Lama No. 10', 'city' => 'Depok',
                'province' => 'Jawa Barat', 'timezone' => 'Asia/Jakarta',
            ]);
            $user = User::where('email', $tenant->owner_email)->first()
                ?? User::create(['name' => 'Kasir', 'email' => 'kasir@histori.test', 'password' => bcrypt('password'), 'role' => 'kasir', 'active' => true]);
            $supplier = Supplier::create(['name' => 'Supplier Lama', 'active' => true]);

            $order = Order::create([
                'order_number' => 'ORD-HIST-001', 'outlet_id' => $outlet->getKey(), 'user_id' => $user->getKey(),
                'subtotal' => 100000, 'total_amount' => 100000, 'payment_status' => 'paid', 'order_status' => 'pending',
            ]);
            $po = PurchaseOrder::create([
                'po_number' => 'PO-HIST-001', 'supplier_id' => $supplier->getKey(), 'outlet_id' => $outlet->getKey(),
                'user_id' => $user->getKey(), 'total_amount' => 50000, 'status' => 'draft',
            ]);
            $this->assertSame('Jl. Cabang Lama No. 10', $order->fresh()->branch_address_snapshot);
            $this->assertSame('Depok', $order->fresh()->branch_city_snapshot);
            $this->assertSame('PT Histori Lama', $order->fresh()->company_name_snapshot);
            $this->assertSame('Jl. Perusahaan Lama 1', $order->fresh()->company_address_snapshot);
            $this->assertSame('Jl. Cabang Lama No. 10', $po->fresh()->branch_address_snapshot);
            $this->assertSame('PT Histori Lama', $po->fresh()->company_name_snapshot);

            // Alamat cabang & company berubah setelah transaksi.
            $outlet->update(['name' => 'Cabang Baru', 'address' => 'Jl. Cabang Baru No. 99', 'city' => 'Bogor']);
        } finally {
            $db->restoreCentral();
        }
        $tenant->update(['company_name' => 'PT Histori Baru', 'address' => 'Jl. Perusahaan Baru 9']);
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $tenant->activeSubscription->getKey(), 'number' => 'INV-HIST-001',
            'amount' => 99000, 'status' => 'pending', 'due_at' => now()->addDay(),
        ]);
        $this->assertSame('PT Histori Baru', $invoice->company_name_snapshot);
        $tenant->update(['company_name' => 'PT Histori Berganti Lagi', 'address' => 'Jl. Lain Lagi']);
        $this->assertSame('PT Histori Baru', $invoice->fresh()->company_name_snapshot);
        $this->assertSame('Jl. Perusahaan Baru 9', $invoice->fresh()->company_address_snapshot);

        $db->useTenant($tenant->fresh());
        try {
            $o = Order::where('order_number', 'ORD-HIST-001')->firstOrFail();
            $this->assertSame('Jl. Cabang Lama No. 10', $o->branch_address_snapshot);
            $this->assertSame('Cabang Lama', $o->branch_name_snapshot);
            $this->assertSame('PT Histori Lama', $o->company_name_snapshot);
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_industry_roles_seeded_in_tenant_mapped_and_exposed_via_api_and_admin(): void
    {
        $tenant = $this->makeTenant('toko_rbac');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $expected = ['company_admin', 'finance_manager', 'branch_manager', 'branch_supervisor', 'cashier',
                'operational_staff', 'mechanic', 'laundry_operator', 'pharmacist', 'auditor', 'read_only_user'];
            foreach ($expected as $slug) {
                $this->assertTrue(Role::where('slug', $slug)->exists(), 'Role industri hilang: '.$slug);
            }
            $this->assertSame(16, Role::count()); // 5 role dasar (owner/manager/admin/kasir/gudang) + 11 industri
            $pharmacist = Role::where('slug', 'pharmacist')->firstOrFail();
            $this->assertTrue($pharmacist->hasPermission('create-transaksi'));
            $this->assertTrue($pharmacist->hasPermission('view-inventori'));
            $this->assertFalse($pharmacist->hasPermission('delete-transaksi'));
            $cashier = Role::where('slug', 'cashier')->firstOrFail();
            $this->assertTrue($cashier->hasPermission('pos-access'));
            $this->assertFalse($cashier->hasPermission('view-finance'));
            $mechanic = Role::where('slug', 'mechanic')->firstOrFail();
            $this->assertSame(['create-transaksi', 'dashboard-access', 'edit-transaksi', 'view-inventori', 'view-master-data', 'view-operasional', 'view-transaksi'], $mechanic->permissions->pluck('slug')->sort()->values()->all());
        } finally {
            $db->restoreCentral();
        }

        // Admin page RBAC.
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/rbac')->assertOk()
            ->assertSee('RBAC Platform', false)->assertSee('Mechanic', false)->assertSee('Pharmacist', false);

        // API Core roles (owner).
        $this->tenantOwner('toko_rbac', 'rbac@tenant.test');
        $login = $this->postJson('/api/v1/login', ['email' => 'rbac@tenant.test', 'password' => 'password'])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('token'), 'X-Tenant-Slug' => 'toko_rbac'];
        $this->withHeaders($headers)->getJson('/api/core/v1/rbac/roles')->assertOk()
            ->assertJsonFragment(['slug' => 'pharmacist', 'name' => 'Pharmacist'])
            ->assertJsonStructure(['data' => ['roles', 'industry_templates']]);

        // Command idempoten untuk tenant existing.
        $this->artisan('saas:rbac:seed-industry', ['--tenant' => 'toko_rbac'])->assertSuccessful();
        $db->useTenant($tenant->fresh());
        try {
            $this->assertSame(16, Role::count());
            $this->assertSame(11, Role::whereIn('slug', ['company_admin', 'finance_manager', 'branch_manager', 'branch_supervisor', 'cashier', 'operational_staff', 'mechanic', 'laundry_operator', 'pharmacist', 'auditor', 'read_only_user'])->count());
        } finally {
            $db->restoreCentral();
        }
    }
}
