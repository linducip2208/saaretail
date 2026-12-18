<?php

namespace Tests\Feature\Saas;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\ProductBranchSeat;
use App\Models\Saas\ProductInvoiceItem;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\User;
use App\Services\Saas\TenantDatabaseManager;
use App\Services\Saas\TenantPlanService;
use Illuminate\Support\Facades\DB;

class TenantPlanBillingTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function owner(Tenant $tenant, string $email = 'owner@plan.test', string $role = 'owner'): GlobalUser
    {
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => ucfirst($role), 'email' => $email, 'password' => bcrypt('password'),
                    'role' => $role === 'owner' ? 'owner' : $role, 'active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
        $global = GlobalUser::firstOrCreate(
            ['email' => $email],
            ['name' => ucfirst($role), 'password' => 'password', 'email_verified_at' => now()]
        );
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
            ['role' => $role, 'active' => true, 'accepted_at' => now()]
        );

        return $global;
    }

    /** @return array<string,string> */
    private function apiHeaders(string $slug, string $email = 'owner@plan.test'): array
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => $email, 'password' => 'password', 'tenant_slug' => $slug,
        ])->assertOk();
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$login->json('token'), 'X-Tenant-Slug' => $slug];
    }

    private function loginWeb(string $email = 'owner@plan.test'): void
    {
        $this->app['auth']->forgetGuards();
        \Illuminate\Support\Facades\Auth::shouldUse('web');
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->app['auth']->forgetGuards();
        \Illuminate\Support\Facades\Auth::shouldUse('web');
        $this->get('/lanjut')->assertRedirect('/app');
    }

    /** @return list<int> */
    private function createOutlets(Tenant $tenant, array $codes): array
    {
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $ids = [];
            foreach ($codes as $i => $code) {
                $outlet = Outlet::create(['name' => 'Cabang '.$code, 'code' => $code, 'active' => true]);
                $ids[] = (int) $outlet->getKey();
            }

            return $ids;
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_catalog_and_admin_plan_management(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_plan_cat');
        $this->owner($tenant, 'cat@plan.test');

        $this->actingAs($super, 'saas')->get('/saas/product-plans')->assertOk()
            ->assertSee('Plan per Aplikasi', false)->assertSee('Retail Starter', false);

        $this->actingAs($super, 'saas')->post(route('saas.product-plans.store'), [
            'product_slug' => 'pos-retail', 'slug' => 'custom', 'name' => 'Retail Custom',
            'price_monthly' => 125000, 'extra_outlet_price_monthly' => 45000, 'included_outlets' => 2,
            'trial_days' => 7, 'grace_days' => 5, 'features' => 'kasir, laporan', 'active' => 1,
        ])->assertSessionHas('success');
        $custom = ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'custom')->firstOrFail();
        $this->assertSame(125000, (int) $custom->price_monthly);
        $this->assertSame(375000, (int) $custom->price_quarterly);
        $this->assertSame(45000, (int) $custom->extra_outlet_price_monthly);
        $this->assertSame(['kasir', 'laporan'], $custom->features);

        // Duplikat slug per aplikasi ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.product-plans.store'), [
            'product_slug' => 'pos-retail', 'slug' => 'custom', 'name' => 'Dup',
            'price_monthly' => 10000, 'extra_outlet_price_monthly' => 1000, 'included_outlets' => 1,
        ])->assertSessionHasErrors('slug');

        $this->actingAs($super, 'saas')->patch(route('saas.product-plans.update', $custom->getKey()), [
            'product_slug' => 'pos-retail', 'slug' => 'custom', 'name' => 'Retail Custom 2',
            'price_monthly' => 130000, 'extra_outlet_price_monthly' => 47000, 'included_outlets' => 2,
            'trial_days' => 7, 'grace_days' => 5, 'active' => 0,
        ])->assertSessionHas('success');
        $custom->refresh();
        $this->assertSame('Retail Custom 2', $custom->name);
        $this->assertFalse($custom->active);

        // API katalog: 5 aplikasi, harga beda tiap aplikasi, outlet termasuk default 1.
        $headers = $this->apiHeaders('toko_plan_cat', 'cat@plan.test');
        $res = $this->withHeaders($headers)->getJson('/api/core/v1/product-plans')->assertOk();
        $plans = collect($res->json('data'));
        $this->assertGreaterThanOrEqual(15, $plans->count());
        $retail = $plans->firstWhere(fn ($p) => $p['product_slug'] === 'pos-retail' && $p['slug'] === 'starter');
        $resto = $plans->firstWhere(fn ($p) => $p['product_slug'] === 'pos-resto' && $p['slug'] === 'starter');
        $this->assertSame(99000, $retail['price_monthly']);
        $this->assertSame(149000, $resto['price_monthly']);
        $this->assertNotSame($retail['price_monthly'], $resto['price_monthly']);
        $this->assertSame(1, $retail['included_outlets']);
        $this->assertSame(49000, $retail['extra_outlet_price_monthly']);
        $this->assertSame(59000, $resto['extra_outlet_price_monthly']);
    }

    public function test_per_application_subscription_branch_seats_invoice_and_quote_isolation(): void
    {
        $tenant = $this->makeTenant('toko_plan_api');
        $this->owner($tenant, 'api@plan.test');
        // Outlet default PUSAT hasil provisioning.
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outletA = (int) Outlet::query()->firstOrFail()->getKey();
        } finally {
            $db->restoreCentral();
        }
        [$outletB, $outletC] = $this->createOutlets($tenant, ['PLB', 'PLC']);

        // Retail starter tanpa trial agar langsung aktif + invoice.
        app(TenantPlanService::class)->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update(['trial_days' => 0]);

        $headers = $this->apiHeaders('toko_plan_api', 'api@plan.test');

        // Quote: 1 aplikasi 1 outlet termasuk; outlet ke-2 berbayar. Harga beda per aplikasi.
        $q1 = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/quote', [
            'product_slug' => 'pos-retail', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA, $outletB],
        ])->assertOk();
        $this->assertSame(148000, $q1->json('data.total'));
        $this->assertSame(99000, $q1->json('data.base_price'));
        $this->assertSame(1, $q1->json('data.included_outlets'));
        $this->assertSame(1, $q1->json('data.billable_seats'));
        $this->assertSame(49000, $q1->json('data.extra_outlet_unit_price'));

        $q2 = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/quote', [
            'product_slug' => 'pos-resto', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA, $outletB],
        ])->assertOk();
        $this->assertSame(208000, $q2->json('data.total'));
        $this->assertSame(149000, $q2->json('data.base_price'));
        $this->assertSame(59000, $q2->json('data.extra_outlet_unit_price'));

        // Berlangganan Retail (2 outlet) -> invoice 148.000 + 2 branch seat.
        $sub1 = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-retail', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA, $outletB],
        ])->assertCreated();
        $this->assertSame('active', $sub1->json('data.subscription.status'));
        $this->assertCount(2, $sub1->json('data.seats'));
        $this->assertSame(148000, $sub1->json('data.invoice.amount'));
        $sub1Id = $sub1->json('data.subscription.id');
        $invoice = SubscriptionInvoice::where('purpose', 'product_subscription')->latest('id')->firstOrFail();
        $items = ProductInvoiceItem::where('subscription_invoice_id', $invoice->getKey())->get();
        $this->assertSame(2, $items->count());
        $this->assertSame(['app_base', 'branch_seat'], $items->pluck('item_type')->all());
        $this->assertSame(148000, (int) $items->sum('amount'));
        $seats = ProductBranchSeat::where('product_subscription_id', $sub1Id)->orderBy('id')->get();
        $this->assertTrue((bool) $seats[0]->is_included);
        $this->assertFalse((bool) $seats[1]->is_included);
        $this->assertSame(49000, (int) $seats[1]->unit_price);

        // Berlangganan aplikasi kedua (RestO, 1 outlet) -> dihitung langganan terpisah (trial).
        $sub2 = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-resto', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA],
        ])->assertCreated();
        $this->assertSame('trial', $sub2->json('data.subscription.status'));
        $this->assertNull($sub2->json('data.invoice'));
        $this->assertSame(2, ProductSubscription::where('tenant_id', $tenant->getKey())->whereIn('status', ['trial', 'active'])->count());

        // Ringkasan: 2 aplikasi terpisah, retail 2 cabang (1 ekstra), resto 1 cabang.
        $list = $this->withHeaders($headers)->getJson('/api/core/v1/subscription/products')->assertOk();
        $rows = collect($list->json('data'))->keyBy('product_slug');
        $this->assertTrue($rows->has('pos-retail') && $rows->has('pos-resto'));
        $this->assertSame(2, $rows['pos-retail']['active_branches']);
        $this->assertSame(1, $rows['pos-retail']['extra_branches']);
        $this->assertSame(148000, $rows['pos-retail']['estimated_period_total']);
        $this->assertSame(149000, $rows['pos-resto']['estimated_period_total']);

        // Tambah branch seat RestO (outlet B) -> outlet ke-2 berbayar 59.000 (trial belum ditagih).
        $seatAdd = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-resto/branches', [
            'outlet_id' => $outletB,
        ])->assertCreated();
        $this->assertFalse($seatAdd->json('data.seat.is_included'));
        $this->assertSame(59000, $seatAdd->json('data.seat.unit_price'));
        $this->assertNull($seatAdd->json('data.invoice'));
        $quoteResto = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/quote', [
            'product_slug' => 'pos-resto', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA, $outletB],
        ])->assertOk();
        $this->assertSame(208000, $quoteResto->json('data.total'));

        // Lepas branch B -> seat nonaktif + rebalance.
        $this->withHeaders($headers)->deleteJson('/api/core/v1/subscription/products/pos-resto/branches/'.$outletB)->assertOk();
        $this->assertFalse(ProductBranchSeat::where('product_subscription_id', $sub2->json('data.subscription.id'))
            ->where('outlet_id', $outletB)->where('status', 'active')->exists());

        // Isolasi branch seat di API Core: Retail seat A/B, RestO hanya A.
        $this->withHeaders($headers + ['X-Product' => 'pos-retail', 'X-Branch-Id' => $outletC])
            ->getJson('/api/core/v1/health')->assertStatus(403)->assertJsonPath('code', 'BRANCH_NOT_ENTITLED');
        $this->withHeaders($headers + ['X-Product' => 'pos-retail', 'X-Branch-Id' => $outletA])
            ->getJson('/api/core/v1/health')->assertOk();
        $this->withHeaders($headers + ['X-Product' => 'pos-resto', 'X-Branch-Id' => $outletB])
            ->getJson('/api/core/v1/health')->assertStatus(403)->assertJsonPath('code', 'BRANCH_NOT_ENTITLED');
        $this->withHeaders($headers + ['X-Product' => 'pos-resto', 'X-Branch-Id' => $outletA])
            ->getJson('/api/core/v1/health')->assertOk();

        // Role kasir tidak boleh mengelola langganan aplikasi.
        $tenant2 = $this->makeTenant('toko_plan_cashier');
        $this->owner($tenant2, 'kasir@plan.test', 'cashier');
        $cashierHeaders = $this->apiHeaders('toko_plan_cashier', 'kasir@plan.test');
        $this->withHeaders($cashierHeaders)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-retail', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
        ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

        // Isolasi tenant: company lain tidak melihat langganan tenant ini.
        $this->owner($tenant2, 'owner2@plan.test');
        $headers2 = $this->apiHeaders('toko_plan_cashier', 'owner2@plan.test');
        $this->withHeaders($headers2)->getJson('/api/core/v1/subscription/products')->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_branch_seat_enforced_in_web_workspace_and_admin_flow(): void
    {
        $tenant = $this->makeTenant('toko_plan_web');
        $this->owner($tenant, 'web@plan.test');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outletA = (int) Outlet::query()->firstOrFail()->getKey();
        } finally {
            $db->restoreCentral();
        }
        [$outletB] = $this->createOutlets($tenant, ['WEB2']);

        $this->loginWeb('web@plan.test');
        $this->get('/app/workspace/plans')->assertOk()
            ->assertSee('Paket Aplikasi &amp; Cabang', false)
            ->assertSee('Katalog Plan per Aplikasi', false)
            ->assertSee('Retail Starter', false);

        // Quote via halaman workspace.
        $this->get('/app/workspace/plans?product_slug=pos-retail&plan_slug=starter&billing_cycle=monthly&outlet_ids[]='.$outletA.'&outlet_ids[]='.$outletB)
            ->assertOk()->assertSee('Hasil simulasi', false)->assertSee('148,000', false);

        // Berlangganan via workspace (trial default) -> sukses + seat tersimpan.
        $this->post(route('workspace.plans.subscribe'), [
            'product_slug' => 'pos-resto', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA],
        ])->assertSessionHas('success');
        $sub = ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')->firstOrFail();
        $this->assertSame('trial', $sub->status);
        $this->assertTrue(ProductBranchSeat::where('product_subscription_id', $sub->getKey())->where('outlet_id', $outletA)->exists());

        // Tambah cabang B via workspace (di luar 1 termasuk -> unit_price 59.000, trial belum ditagih).
        $this->post(route('workspace.plans.branches.add', 'pos-resto'), ['outlet_id' => $outletB])
            ->assertSessionHas('success');
        $seatB = ProductBranchSeat::where('product_subscription_id', $sub->getKey())->where('outlet_id', $outletB)->firstOrFail();
        $this->assertSame(59000, (int) $seatB->unit_price);
        $this->assertFalse((bool) $seatB->is_included);

        // Outlet tidak valid ditolak.
        $this->post(route('workspace.plans.branches.add', 'pos-resto'), ['outlet_id' => 999999])
            ->assertSessionHasErrors('outlet_id');

        // Sinkron cabang (outlet B sudah seated; tidak menduplikasi).
        $this->post(route('workspace.plans.sync', 'pos-resto'))->assertSessionHas('success');
        $this->assertSame(2, ProductBranchSeat::where('product_subscription_id', $sub->getKey())->where('status', 'active')->count());

        // Lepas cabang B + ganti plan (RestO pro included 3 -> seat A included).
        $this->delete(route('workspace.plans.branches.remove', ['pos-resto', $outletB]))
            ->assertSessionHas('success');
        $this->post(route('workspace.plans.change', 'pos-resto'), [
            'plan_slug' => 'pro', 'billing_cycle' => 'monthly',
        ])->assertSessionHas('success');
        $newSub = ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail();
        $this->assertSame('pro', $newSub->plan->slug);

        // Halaman menampilkan langganan & tombol kelola.
        $this->get('/app/workspace/plans')->assertOk()->assertSee('RestO', false)->assertSee('pro', false);
    }

    public function test_plan_change_downgrade_guard_cancel_and_billing_cycle_lifecycle(): void
    {
        $tenant = $this->makeTenant('toko_plan_life');
        $this->owner($tenant, 'life@plan.test');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outletA = (int) Outlet::query()->firstOrFail()->getKey();
        } finally {
            $db->restoreCentral();
        }
        [$outletB, $outletC] = $this->createOutlets($tenant, ['LIFB', 'LIFC']);
        app(TenantPlanService::class)->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-retail')->where('slug', 'starter')->update(['trial_days' => 0]);
        $headers = $this->apiHeaders('toko_plan_life', 'life@plan.test');
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-retail', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA, $outletB],
        ])->assertCreated();

        // Plan tujuan downgrade tanpa izin outlet tambahan + cabang aktif melebihi jatah -> 422.
        $locked = ProductPlan::create([
            'product_slug' => 'pos-retail', 'slug' => 'locked', 'name' => 'Retail Locked',
            'price_monthly' => 50000, 'price_quarterly' => 150000, 'price_yearly' => 500000,
            'extra_outlet_price_monthly' => 0, 'extra_outlet_price_quarterly' => 0, 'extra_outlet_price_yearly' => 0,
            'included_outlets' => 1, 'trial_days' => 0, 'grace_days' => 7, 'active' => true,
        ]);
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-retail/change', [
            'plan_slug' => 'locked', 'billing_cycle' => 'monthly',
        ])->assertStatus(422)->assertJsonValidationErrors('plan_slug');
        $this->assertSame('starter', ProductSubscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail()->plan->slug);

        // Upgrade ke pro (3 outlet termasuk) -> berhasil, invoice baru dengan line prorasi, sub lama cancelled.
        $change = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-retail/change', [
            'plan_slug' => 'pro', 'billing_cycle' => 'monthly',
        ])->assertOk();
        $this->assertSame('pro', $change->json('data.subscription.plan_slug'));
        $this->assertGreaterThan(0, $change->json('data.quote.proration_credit'));
        $current = ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-retail')
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail();
        $this->assertSame('pro', $current->plan->slug);
        $this->assertSame(1, ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-retail')->where('status', 'cancelled')->count());
        $invoice = SubscriptionInvoice::where('purpose', 'product_subscription')->latest('id')->firstOrFail();
        $items = ProductInvoiceItem::where('subscription_invoice_id', $invoice->getKey())->get();
        $this->assertTrue($items->contains('item_type', 'proration'));
        $this->assertSame((int) $invoice->subtotal, (int) $items->sum('amount'));

        // Cabang ke-3 masih termasuk pro (included 3) -> tanpa invoice baru.
        $invBefore = SubscriptionInvoice::where('purpose', 'product_subscription')->count();
        $add = $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-retail/branches', [
            'outlet_id' => $outletC,
        ])->assertCreated();
        $this->assertTrue($add->json('data.seat.is_included'));
        $this->assertNull($add->json('data.invoice'));
        $this->assertSame($invBefore, SubscriptionInvoice::where('purpose', 'product_subscription')->count());

        // Cancel aplikasi -> langganan & seat nonaktif, entitlement product plan off.
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-retail/cancel')->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->assertFalse(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-retail'));
        $this->assertSame(0, ProductBranchSeat::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-retail')->where('status', 'active')->count());

        // Lifecycle: trial RestO kedaluwarsa -> expired; langganan Apotek aktif due <=3 hari -> invoice recurring.
        ProductPlan::where('product_slug', 'pos-apotek')->where('slug', 'starter')->update(['trial_days' => 0]);
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-resto', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
        ])->assertCreated();
        ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')
            ->update(['trial_ends_at' => now()->subDay()]);
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-apotek', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
        ])->assertCreated();
        ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-apotek')
            ->where('status', 'active')->update(['current_period_ends_at' => now()->addDay()]);
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $this->assertSame('expired', ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')->latest('id')->firstOrFail()->status);
        $renewal = SubscriptionInvoice::where('purpose', 'product_renewal')->latest('id')->first();
        $this->assertNotNull($renewal);
        $this->assertSame(139000, (int) $renewal->subtotal);
        $this->assertTrue(ProductInvoiceItem::where('subscription_invoice_id', $renewal->getKey())->where('item_type', 'app_base')->exists());
    }

    public function test_scheduled_plan_change_usage_quota_and_plan_reports(): void
    {
        $tenant = $this->makeTenant('toko_plan_gov');
        $this->owner($tenant, 'gov@plan.test');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outletA = (int) Outlet::query()->firstOrFail()->getKey();
        } finally {
            $db->restoreCentral();
        }
        $service = app(TenantPlanService::class);
        $service->ensureDefaults();
        ProductPlan::where('product_slug', 'pos-resto')->where('slug', 'starter')->update(['trial_days' => 0]);
        $headers = $this->apiHeaders('toko_plan_gov', 'gov@plan.test');

        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/subscribe', [
            'product_slug' => 'pos-resto', 'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
            'outlet_ids' => [$outletA],
        ])->assertCreated();

        // Quota: 2.400 / 3.000 = 80% -> soft; 3.200 -> hard + estimasi overage 200×700 = 140.000.
        $service->recordUsage($tenant->fresh(), 'pos-resto', 'transactions', 2400, $outletA);
        $usage = $this->withHeaders($headers)->getJson('/api/core/v1/subscription/products/pos-resto/usage')->assertOk();
        $tx = collect($usage->json('data.metrics'))->firstWhere('metric_key', 'transactions');
        $this->assertSame(2400, $tx['used']);
        $this->assertSame(3000, $tx['limit']);
        $this->assertSame(80.0, (float) $tx['percent']);
        $this->assertSame('soft', $tx['status']);
        $this->assertSame(0, $usage->json('data.estimated_overage_total'));

        $service->recordUsage($tenant->fresh(), 'pos-resto', 'transactions', 3200, $outletA);
        $usageHard = $this->withHeaders($headers)->getJson('/api/core/v1/subscription/products/pos-resto/usage')->assertOk();
        $txHard = collect($usageHard->json('data.metrics'))->firstWhere('metric_key', 'transactions');
        $this->assertSame('hard', $txHard['status']);
        $this->assertSame(200, $txHard['overage_units']);
        $this->assertSame(140000, $usageHard->json('data.estimated_overage_total'));

        // Jadwalkan ganti plan ke Pro (quarterly) 5 hari lagi via API.
        $effective = now()->addDays(5)->toDateTimeString();
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-resto/schedule', [
            'plan_slug' => 'pro', 'billing_cycle' => 'quarterly', 'effective_at' => $effective,
        ])->assertOk()->assertJsonPath('data.scheduled_plan_slug', 'pro')
            ->assertJsonPath('data.scheduled_billing_cycle', 'quarterly');
        $list = $this->withHeaders($headers)->getJson('/api/core/v1/subscription/products')->assertOk();
        $row = collect($list->json('data'))->firstWhere('product_slug', 'pos-resto');
        $this->assertSame('pro', $row['scheduled_plan']['plan_slug']);
        $this->assertSame('quarterly', $row['scheduled_plan']['billing_cycle']);
        $this->assertSame('hard', $row['quota']['metrics'][0]['status']);

        // Sebelum jatuh tempo: belum diterapkan.
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $current = ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail();
        $this->assertSame('starter', $current->plan->slug);

        // Paksa jatuh tempo -> command menerapkan jadwal (sub baru pro quarterly, audit).
        $current->update(['scheduled_at' => now()->subMinute()]);
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $applied = ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail();
        $this->assertSame('pro', $applied->plan->slug);
        $this->assertSame('quarterly', $applied->billing_cycle);
        $this->assertNull($applied->scheduled_plan_id);

        // Jadwal lalu dibatalkan.
        $this->withHeaders($headers)->postJson('/api/core/v1/subscription/products/pos-resto/schedule', [
            'plan_slug' => 'starter', 'billing_cycle' => 'monthly', 'effective_at' => now()->addDays(3)->toDateTimeString(),
        ])->assertOk();
        $this->withHeaders($headers)->deleteJson('/api/core/v1/subscription/products/pos-resto/schedule')->assertOk()
            ->assertJsonPath('data.scheduled_plan_id', null);

        // Laporan platform baru: plan_adoption, plan_quota_pressure, mrr_by_plan.
        $super = $this->makeSuperadmin();
        foreach (['plan_adoption', 'plan_quota_pressure', 'mrr_by_plan'] as $reportKey) {
            $this->actingAs($super, 'saas')->get('/saas/reports/'.$reportKey)->assertOk();
        }
        $adoption = app(\App\Services\Saas\ReportCenterService::class)
            ->platformReport('plan_adoption', \Illuminate\Http\Request::create('/saas/reports/plan_adoption', 'GET'));
        $this->assertSame('pos-resto', $adoption['rows'][0][1]);
        $mrr = app(\App\Services\Saas\ReportCenterService::class)
            ->platformReport('mrr_by_plan', \Illuminate\Http\Request::create('/saas/reports/mrr_by_plan', 'GET'));
        $this->assertNotEmpty($mrr['rows']);
        $pressure = app(\App\Services\Saas\ReportCenterService::class)
            ->platformReport('plan_quota_pressure', \Illuminate\Http\Request::create('/saas/reports/plan_quota_pressure', 'GET'));
        $this->assertSame(3200, $pressure['rows'][0][3]);
        $this->assertSame(15000, $pressure['rows'][0][4]);
        $this->assertSame('ok', $pressure['rows'][0][6]);

        // Katalog API memuat laporan plan baru (scope platform).
        $catalog = $this->withHeaders($headers)->getJson('/api/core/v1/reports/catalog')->assertOk();
        $items = collect($catalog->json('data'));
        $this->assertSame('platform', $items->firstWhere('report_key', 'plan_adoption')['scope']);
        $this->assertSame('platform', $items->firstWhere('report_key', 'mrr_by_plan')['scope']);

        // Web workspace: jadwalkan ganti plan lalu batalkan.
        $this->loginWeb('gov@plan.test');
        $this->post(route('workspace.plans.schedule', 'pos-resto'), [
            'plan_slug' => 'starter', 'billing_cycle' => 'monthly', 'effective_at' => now()->addDays(4)->toDateTimeString(),
        ])->assertSessionHas('success');
        $this->assertNotNull(ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail()->scheduled_plan_id);
        $this->delete(route('workspace.plans.schedule.cancel', 'pos-resto'))->assertSessionHas('success');
        $this->assertNull(ProductSubscription::where('tenant_id', $tenant->getKey())->where('product_slug', 'pos-resto')
            ->whereIn('status', ['trial', 'active'])->latest('id')->firstOrFail()->scheduled_plan_id);
        $this->get('/app/workspace/plans')->assertOk()->assertSee('Transaksi bulan ini', false);
    }
}
