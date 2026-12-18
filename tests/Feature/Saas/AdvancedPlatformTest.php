<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Plan;
use App\Models\Saas\PlanAddon;
use App\Models\Saas\SaasCmsBanner;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasLead;
use App\Models\Saas\SaasNotification;
use App\Models\Saas\SaasNotificationTemplate;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionRequest;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantAddon;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\NotificationService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\SubscriptionService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

/**
 * SaaS Core v1.2: auto-recurring/dunning, add-on, scheduled plan, checkout,
 * template + retry notifikasi, backup admin, CMS/leads publik, monitor.
 */
class AdvancedPlatformTest extends SaasTestCase
{
    private function tenantUser(string $slug, string $email, string $role = 'owner', string $password = 'password'): void
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->where('email', $email)
                    ->update(['password' => Hash::make($password), 'role' => $role, 'active' => true]);
            } else {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'Uji', 'email' => $email, 'password' => Hash::make($password),
                    'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
    }

    private function centralUser(string $email, string $password = 'password'): GlobalUser
    {
        return GlobalUser::create([
            'name' => 'Uji', 'email' => $email, 'password' => $password, 'email_verified_at' => now(),
        ]);
    }

    private function membership(string $slug, GlobalUser $user, string $role = 'owner'): void
    {
        TenantMembership::create([
            'tenant_id' => Tenant::where('slug', $slug)->firstOrFail()->getKey(),
            'global_user_id' => $user->getKey(), 'role' => $role,
            'active' => true, 'accepted_at' => now(),
        ]);
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    private function makeProPlan(string $slug = 'pro_adv', int $monthly = 300000): Plan
    {
        return Plan::create([
            'slug' => $slug, 'name' => 'Pro '.$slug, 'price_monthly' => $monthly,
            'price_quarterly' => $monthly * 3, 'price_yearly' => $monthly * 12,
            'trial_days' => 14, 'max_outlets' => 5, 'max_users' => 20,
            'max_products' => 3, 'max_storage_mb' => 2048, 'active' => true,
        ]);
    }

    // ── Auto recurring, dunning, scheduled plan ─────────────────────────

    public function test_billing_cycle_generates_recurring_invoice_idempotently(): void
    {
        $tenant = $this->makeTenant('toko_rec');
        $sub = $tenant->activeSubscription;
        $sub->update(['status' => 'active', 'billing_cycle' => 'monthly', 'auto_renew' => true, 'current_period_ends_at' => now()->addDays(2)]);

        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $invoices = SubscriptionInvoice::where('subscription_id', $sub->getKey())->get();
        $this->assertCount(1, $invoices);
        $this->assertSame('renewal', $invoices[0]->purpose);
        $this->assertSame(99000, (int) $invoices[0]->amount);
        $this->assertNotNull($invoices[0]->period_key);

        // Jalankan lagi di hari yang sama: tidak menggandakan invoice.
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $this->assertCount(1, SubscriptionInvoice::where('subscription_id', $sub->getKey())->get());
    }

    public function test_dunning_sends_daily_reminder_and_scheduled_plan_applies(): void
    {
        $tenant = $this->makeTenant('toko_dun');
        $sub = $tenant->activeSubscription;
        $sub->update(['status' => 'past_due', 'grace_ends_at' => now()->addDays(3)]);
        $pro = $this->makeProPlan();

        // Dunning 1x per hari.
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $sub->refresh();
        $this->assertSame(1, (int) $sub->dunning_attempts);
        $this->assertNotNull($sub->last_dunning_at);
        $this->assertTrue(SaasNotification::where('event', 'payment.reminder')->where('tenant_id', $tenant->getKey())->exists());
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $this->assertSame(1, (int) $sub->fresh()->dunning_attempts);

        // Scheduled plan change dieksekusi saat waktunya tiba.
        $sub->update(['status' => 'active', 'grace_ends_at' => null, 'current_period_ends_at' => now()->addDays(20),
            'scheduled_plan_id' => $pro->getKey(), 'scheduled_billing_cycle' => 'monthly', 'scheduled_at' => now()->subMinute()]);
        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();
        $newSub = Subscription::where('tenant_id', $tenant->getKey())->latest('id')->first();
        $this->assertSame($pro->getKey(), (int) $newSub->plan_id);
        $this->assertSame('active', $newSub->status);
    }

    public function test_admin_schedule_plan_route(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_sch');
        $this->makeProPlan('pro_sch');
        $this->actingAs($super, 'saas')->post(route('saas.tenants.schedule', $tenant->getKey()), [
            'plan_slug' => 'pro_sch', 'billing_cycle' => 'yearly', 'effective_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');
        $sub = $tenant->fresh()->activeSubscription;
        $this->assertNotNull($sub->scheduled_at);
        $this->assertSame('yearly', $sub->scheduled_billing_cycle);
    }

    // ── Add-on ─────────────────────────────────────────────────────────

    public function test_addon_activation_increases_plan_limit_and_feature(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_addon');
        $this->actingAs($super, 'saas')->post(route('saas.plans.addons.store'), [
            'code' => 'extra_outlet', 'name' => 'Extra Outlet', 'feature_key' => 'max_outlets',
            'limit_value' => '2', 'price_monthly' => 50000,
        ])->assertSessionHas('success');
        $addon = PlanAddon::where('code', 'extra_outlet')->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.plans.addons.store'), [
            'code' => 'loyalty_pack', 'name' => 'Loyalty Pack', 'feature_key' => 'loyalty',
            'limit_value' => null, 'price_monthly' => 30000,
        ])->assertSessionHas('success');
        $featureAddon = PlanAddon::where('code', 'loyalty_pack')->firstOrFail();

        $ent = app(EntitlementService::class);
        $this->assertSame(1, $ent->limit($tenant->fresh(), 'max_outlets'));
        $this->assertFalse($ent->limit($tenant->fresh(), 'loyalty', false));

        $this->actingAs($super, 'saas')->post(route('saas.tenants.addons.activate', $tenant->getKey()), ['addon_id' => $addon->getKey()])
            ->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.tenants.addons.activate', $tenant->getKey()), ['addon_id' => $featureAddon->getKey()])
            ->assertSessionHas('success');
        $this->assertSame(3, $ent->limit($tenant->fresh(), 'max_outlets'));
        $this->assertTrue($ent->canAddOutlet($tenant->fresh(), 2));
        $this->assertTrue($ent->limit($tenant->fresh(), 'loyalty', false));

        $this->actingAs($super, 'saas')->delete(route('saas.tenants.addons.deactivate', [$tenant->getKey(), $addon->getKey()]))
            ->assertSessionHas('success');
        $this->assertSame(1, $ent->limit($tenant->fresh(), 'max_outlets'));
        $this->actingAs($super, 'saas')->get(route('saas.plans'))->assertOk()->assertSee('Extra Outlet', false);
    }

    public function test_tenant_requests_addon_and_admin_approves(): void
    {
        $tenant = $this->makeTenant('toko_radd');
        $this->tenantUser('toko_radd', 'radd@toko.test', 'owner');
        $global = $this->centralUser('radd@toko.test');
        $this->membership('toko_radd', $global, 'owner');
        $super = $this->makeSuperadmin();
        $addon = PlanAddon::create([
            'code' => 'extra_user', 'name' => 'Extra User', 'feature_key' => 'max_users',
            'limit_value' => '5', 'price_monthly' => 20000, 'active' => true,
        ]);
        $this->loginTenant('toko_radd', 'radd@toko.test');
        $this->post(route('workspace.subscription.request'), [
            'type' => 'addon', 'addon_slug' => 'extra_user', 'note' => 'butuh user tambahan',
        ])->assertSessionHas('success');
        $req = SubscriptionRequest::where('tenant_id', $tenant->getKey())->where('type', 'addon')->firstOrFail();
        $this->assertSame($addon->getKey(), (int) $req->addon_id);
        $this->actingAs($super, 'saas')->post(route('saas.billing.requests.approve', $req->getKey()))->assertSessionHas('success');
        $this->assertTrue(TenantAddon::where('tenant_id', $tenant->getKey())->where('addon_id', $addon->getKey())->where('status', 'active')->exists());
        $this->assertSame(2 + 5, app(EntitlementService::class)->limit($tenant->fresh(), 'max_users'));
    }

    // ── Marketplace checkout ───────────────────────────────────────────

    public function test_workspace_checkout_creates_invoice_and_activates_plan_after_payment(): void
    {
        $tenant = $this->makeTenant('toko_chk');
        $this->tenantUser('toko_chk', 'chk@toko.test', 'owner');
        $global = $this->centralUser('chk@toko.test');
        $this->membership('toko_chk', $global, 'owner');
        $super = $this->makeSuperadmin();
        $pro = $this->makeProPlan('pro_chk');
        $sub = $tenant->activeSubscription;
        $sub->update(['status' => 'active', 'billing_cycle' => 'monthly', 'current_period_ends_at' => now()->addDays(15)]);
        $this->loginTenant('toko_chk', 'chk@toko.test');

        $this->post(route('workspace.checkout'), ['plan_slug' => 'pro_chk', 'billing_cycle' => 'monthly'])
            ->assertSessionHas('success');
        $invoice = SubscriptionInvoice::where('subscription_id', $sub->getKey())->where('purpose', 'plan_checkout')->firstOrFail();
        $this->assertSame($pro->getKey(), (int) $invoice->target_plan_id);
        $this->assertSame('monthly', $invoice->target_billing_cycle);
        $this->assertGreaterThan(0, (int) $invoice->amount);
        // Belum aktif sebelum lunas.
        $this->assertSame($tenant->fresh()->activeSubscription->plan_id, $sub->plan_id);

        $payment = $invoice->payments()->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.billing.verify', $payment->getKey()))->assertSessionHas('success');
        $this->assertSame('paid', $invoice->fresh()->status);
        $newSub = Subscription::where('tenant_id', $tenant->getKey())->latest('id')->first();
        $this->assertSame($pro->getKey(), (int) $newSub->plan_id);
        $this->assertSame('active', $newSub->status);
        $this->assertSame(1, Subscription::where('tenant_id', $tenant->getKey())->whereIn('status', ['active', 'trial'])->count());
    }

    // ── Template notifikasi & retry ────────────────────────────────────

    public function test_notification_template_rendering_and_retry_failed(): void
    {
        $tenant = $this->makeTenant('toko_tpl');
        SaasNotificationTemplate::create([
            'event' => 'invoice.created', 'channel' => 'email',
            'subject' => 'Tagihan {tenant}', 'body' => 'Halo {tenant}: {title}', 'active' => true,
        ]);
        $svc = app(NotificationService::class);
        $rows = $svc->dispatch('invoice.created', [
            'tenant' => $tenant, 'email' => 'tpl@toko.test', 'title' => 'Invoice INV-1', 'body' => 'Isi asli',
            'channels' => ['email'],
        ]);
        $this->assertSame('sent', $rows[0]->status);
        $this->assertStringContainsString('Toko toko_tpl', $rows[0]->title);
        $this->assertStringContainsString('Invoice INV-1', $rows[0]->body);

        // Retry notifikasi failed via webhook yang kini dikonfigurasi.
        Http::fake(['hook.test/*' => Http::response('ok', 200)]);
        config(['saas.notification_webhook_url' => 'https://hook.test/notif']);
        $failed = SaasNotification::create([
            'tenant_id' => $tenant->getKey(), 'event' => 'custom.event', 'channel' => 'webhook',
            'recipient' => 'tenant:'.$tenant->getKey(), 'title' => 'X', 'body' => 'Y',
            'status' => 'failed', 'attempts' => 1, 'error' => 'gagal', 'payload' => [],
        ]);
        $stats = $svc->retryFailed();
        $this->assertSame(1, $stats['retried']);
        $this->assertSame('sent', $failed->fresh()->status);
        $this->assertSame(2, (int) $failed->fresh()->attempts);
        $this->artisan('saas:notifications:retry')->assertSuccessful();
    }

    // ── Backup admin, CMS, monitor ─────────────────────────────────────

    public function test_admin_backup_panel_run_and_restore_confirm(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_bkadm');
        $dir = storage_path('app/backups/toko_bkadm');
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        $this->actingAs($super, 'saas')->get('/saas/backups')->assertOk()->assertSee('toko_bkadm', false);
        $this->actingAs($super, 'saas')->post(route('saas.backups.run', $tenant->getKey()))->assertSessionHas('success');
        $files = glob($dir.'/*.enc') ?: [];
        $this->assertNotEmpty($files);

        // Konfirmasi slug salah ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.backups.restore', $tenant->getKey()), ['confirm_slug' => 'salah'])
            ->assertSessionHasErrors('confirm_slug');
        // Konfirmasi benar -> restore sqlite berhasil.
        $this->actingAs($super, 'saas')->post(route('saas.backups.restore', $tenant->getKey()), ['confirm_slug' => 'toko_bkadm'])
            ->assertSessionHas('success');
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_cms_admin_and_public_endpoints_with_leads(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk();
        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.store'), [
            'title' => 'Harga SaaS', 'slug' => 'harga-saas', 'content' => 'Mulai Rp99.000',
            'status' => 'published',
        ])->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.cms.banners.store'), [
            'title' => 'Promo Launching', 'subtitle' => 'Diskon 20%', 'position' => 1,
        ])->assertSessionHas('success');
        $page = SaasCmsPage::where('slug', 'harga-saas')->firstOrFail();
        $banner = SaasCmsBanner::where('title', 'Promo Launching')->firstOrFail();

        $this->getJson('/api/core/v1/cms/pages/harga-saas')->assertOk()
            ->assertJsonPath('data.title', 'Harga SaaS');
        $this->getJson('/api/core/v1/cms/banners')->assertOk()
            ->assertJsonPath('data.0.title', 'Promo Launching');
        $this->postJson('/api/core/v1/leads', [
            'name' => 'Calon Pembeli', 'email' => 'lead@test.local', 'company' => 'PT Lead', 'source' => 'demo',
        ])->assertStatus(201)->assertJsonPath('data.status', 'new');
        $lead = SaasLead::where('email', 'lead@test.local')->firstOrFail();
        $this->actingAs($super, 'saas')->patch(route('saas.cms.leads.update', $lead->getKey()), ['status' => 'qualified'])
            ->assertSessionHas('success');
        $this->assertSame('qualified', $lead->fresh()->status);

        // Draft page tidak tampil publik.
        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.store'), [
            'title' => 'Draft Page', 'slug' => 'draft-page', 'status' => 'draft',
        ])->assertSessionHas('success');
        $this->getJson('/api/core/v1/cms/pages/draft-page')->assertNotFound();
    }

    public function test_monitor_command_reports_checks(): void
    {
        $this->artisan('saas:monitor', ['--json' => true])->assertSuccessful();
    }
}
