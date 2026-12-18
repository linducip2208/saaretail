<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\BillingCoupon;
use App\Models\Saas\BillingCreditNote;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\KnowledgeBaseArticle;
use App\Models\Saas\LoginHistory;
use App\Models\Saas\Plan;
use App\Models\Saas\Reseller;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\SaasNotification;
use App\Models\Saas\SaasNotificationPreference;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\SubscriptionRequest;
use App\Models\Saas\SupportTicket;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\NotificationService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * SaaS Core v1.1: billing lanjutan, lifecycle langganan, prorasi, notifikasi,
 * support center, reseller/white-label, staff RBAC + MFA admin, kuota API,
 * pre-backup migrasi, login history.
 */
class CommercialOpsTest extends SaasTestCase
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
        $this->post('/login', ['email' => $email, 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    // ── Billing lanjutan ───────────────────────────────────────────────

    public function test_billing_coupon_tax_pdf_export_refund_and_idempotent_verify(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_billx');
        $sub = $tenant->activeSubscription;

        $this->actingAs($super, 'saas')->post(route('saas.billing.coupons.store'), [
            'code' => 'hemat10', 'name' => 'Hemat 10%', 'type' => 'percent', 'value' => 10,
        ])->assertSessionHas('success');
        $coupon = BillingCoupon::where('code', 'HEMAT10')->firstOrFail();

        $this->actingAs($super, 'saas')->post(route('saas.billing.invoice'), [
            'subscription_id' => $sub->getKey(), 'amount' => 100000, 'due_days' => 7,
            'coupon_code' => 'hemat10', 'tax_percent' => 10, 'notes' => 'uji',
        ])->assertSessionHas('success');

        $invoice = SubscriptionInvoice::where('subscription_id', $sub->getKey())->latest('id')->firstOrFail();
        $this->assertSame(100000, (int) $invoice->subtotal);
        $this->assertSame(10000, (int) $invoice->discount_amount);
        $this->assertSame(9000, (int) $invoice->tax_amount);
        $this->assertSame(99000, (int) $invoice->amount);
        $this->assertSame('HEMAT10', $invoice->coupon_code);
        $this->assertSame(1, (int) $coupon->fresh()->used_count);

        // Kupon invalid ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.billing.invoice'), [
            'subscription_id' => $sub->getKey(), 'amount' => 50000, 'due_days' => 7, 'coupon_code' => 'TIDAKADA',
        ])->assertSessionHasErrors('coupon_code');

        $this->actingAs($super, 'saas')->get(route('saas.billing.invoice.pdf', $invoice->getKey()))->assertOk();
        $this->actingAs($super, 'saas')->get(route('saas.billing.export'))->assertOk();

        $payment = $invoice->payments()->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.billing.verify', $payment->getKey()))->assertSessionHas('success');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', Subscription::find($sub->getKey())->status);
        // Verifikasi ulang idempoten (tidak memperpanjang dua kali / error).
        $endsBefore = Subscription::find($sub->getKey())->current_period_ends_at;
        $this->actingAs($super, 'saas')->post(route('saas.billing.verify', $payment->getKey()))->assertSessionHas('success');
        $this->assertEquals($endsBefore, Subscription::find($sub->getKey())->current_period_ends_at);

        // Refund sebagian -> credit note.
        $this->actingAs($super, 'saas')->post(route('saas.billing.refund', $payment->getKey()), [
            'amount' => 50000, 'reason' => 'uji refund',
        ])->assertSessionHas('success');
        $this->assertSame(50000, (int) $payment->fresh()->refunded_amount);
        $this->assertSame('partially_refunded', $payment->fresh()->status);
        $this->assertDatabaseHas('billing_credit_notes', ['tenant_id' => $tenant->getKey(), 'amount' => 50000], 'central');
        // Refund melebihi sisa ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.billing.refund', $payment->getKey()), [
            'amount' => 60000,
        ])->assertSessionHasErrors('amount');
    }

    public function test_webhook_duplicate_paid_is_idempotent(): void
    {
        $tenant = $this->makeTenant('toko_dupw');
        $sub = $tenant->activeSubscription;
        config(['saas.webhook_secret' => 'rahasia']);
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-DUP-1', 'amount' => 99000,
            'status' => 'pending', 'due_at' => now()->addDay(),
        ]);
        $payload = ['invoice_number' => 'INV-DUP-1', 'reference' => 'R1', 'amount' => 99000, 'status' => 'paid'];
        $sig = hash_hmac('sha256', json_encode($payload), 'rahasia');
        $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => $sig])->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(1, SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->count());
        $ends = Subscription::find($sub->getKey())->current_period_ends_at;
        $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => $sig])
            ->assertOk()->assertJsonPath('duplicate', true);
        $this->assertSame(1, SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->count());
        $this->assertEquals($ends, Subscription::find($sub->getKey())->current_period_ends_at);
    }

    // ── Subscription lifecycle & prorasi ───────────────────────────────

    public function test_billing_cycle_command_transitions_and_notifications(): void
    {
        $t1 = $this->makeTenant('toko_exp1');
        $t1->activeSubscription->update(['trial_ends_at' => now()->subDay()]);
        $t2 = $this->makeTenant('toko_rem1');
        $t2->activeSubscription->update(['trial_ends_at' => now()->addDay()]);
        $t3 = $this->makeTenant('toko_pd1');
        $t3->activeSubscription->update(['status' => 'active', 'current_period_ends_at' => now()->subDay()]);
        $t4 = $this->makeTenant('toko_gr1');
        $t4->activeSubscription->update(['status' => 'past_due', 'grace_ends_at' => now()->subDay()]);

        $this->artisan('saas:billing-cycle', ['--json' => true])->assertSuccessful();

        $this->assertSame('expired', $t1->fresh()->activeSubscription?->status ?? Subscription::where('tenant_id', $t1->getKey())->latest('id')->first()->status);
        $this->assertSame('trial', Subscription::where('tenant_id', $t2->getKey())->latest('id')->first()->status);
        $sub3 = Subscription::where('tenant_id', $t3->getKey())->latest('id')->first();
        $this->assertSame('past_due', $sub3->status);
        $this->assertNotNull($sub3->grace_ends_at);
        $this->assertSame('expired', Subscription::where('tenant_id', $t4->getKey())->latest('id')->first()->status);
        $this->assertTrue(SaasNotification::where('event', 'trial.ending')->where('tenant_id', $t2->getKey())->exists());
        $this->assertTrue(SaasNotification::where('event', 'subscription.past_due')->where('tenant_id', $t3->getKey())->exists());
        $this->assertTrue(SaasNotification::where('event', 'subscription.expired')->where('tenant_id', $t1->getKey())->exists());
    }

    public function test_change_plan_proration_creates_invoice_and_credit_note(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_pror');
        $pro = Plan::create([
            'slug' => 'pro_uji', 'name' => 'Pro Uji', 'price_monthly' => 300000,
            'price_quarterly' => 900000, 'price_yearly' => 3000000, 'trial_days' => 14,
            'max_outlets' => 5, 'max_users' => 20, 'max_storage_mb' => 2048, 'active' => true,
        ]);
        $sub = $tenant->activeSubscription;
        $sub->update(['status' => 'active', 'billing_cycle' => 'monthly', 'current_period_ends_at' => now()->addDays(15)]);

        // Upgrade starter (99000) -> pro (300000): sisa ~15 hari jadi kredit -> invoice selisih.
        $this->actingAs($super, 'saas')->post(route('saas.tenants.subscription', $tenant->getKey()), [
            'plan_slug' => 'pro_uji', 'billing_cycle' => 'monthly',
        ])->assertSessionHas('success');
        $newSub = Subscription::where('tenant_id', $tenant->getKey())->latest('id')->first();
        $this->assertSame($pro->getKey(), (int) $newSub->plan_id);
        $this->assertSame('active', $newSub->status);
        $invoice = SubscriptionInvoice::where('subscription_id', $newSub->getKey())->latest('id')->first();
        $this->assertNotNull($invoice);
        $this->assertGreaterThan(0, (int) $invoice->amount);
        $this->assertLessThan(300000, (int) $invoice->amount);

        // Downgrade pro -> starter: kredit > harga baru -> credit note.
        $newSub->update(['current_period_ends_at' => now()->addDays(15)]);
        $this->actingAs($super, 'saas')->post(route('saas.tenants.subscription', $tenant->getKey()), [
            'plan_slug' => 'starter', 'billing_cycle' => 'monthly',
        ])->assertSessionHas('success');
        $this->assertTrue(BillingCreditNote::where('tenant_id', $tenant->getKey())->exists());
    }

    public function test_tenant_subscription_request_flow_and_admin_approval(): void
    {
        $tenant = $this->makeTenant('toko_req');
        $this->tenantUser('toko_req', 'req@toko.test', 'owner');
        $global = $this->centralUser('req@toko.test');
        $this->membership('toko_req', $global, 'owner');
        $super = $this->makeSuperadmin();
        $pro = Plan::create([
            'slug' => 'pro_req', 'name' => 'Pro Req', 'price_monthly' => 200000,
            'price_yearly' => 2000000, 'trial_days' => 14, 'max_outlets' => 3,
            'max_users' => 10, 'max_storage_mb' => 1024, 'active' => true,
        ]);
        $this->loginTenant('toko_req', 'req@toko.test');

        $this->post(route('workspace.subscription.request'), [
            'type' => 'upgrade', 'plan_slug' => 'pro_req', 'billing_cycle' => 'monthly', 'note' => 'butuh pro',
        ])->assertSessionHas('success');
        $req = SubscriptionRequest::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->assertSame('pending', $req->status);

        $this->actingAs($super, 'saas')->get('/saas/billing')->assertOk()->assertSee('Pro Req', false);
        $this->actingAs($super, 'saas')->post(route('saas.billing.requests.approve', $req->getKey()))->assertSessionHas('success');
        $this->assertSame('approved', $req->fresh()->status);
        $this->assertSame($pro->getKey(), (int) Subscription::where('tenant_id', $tenant->getKey())->latest('id')->first()->plan_id);
        $this->assertTrue(SaasNotification::where('event', 'subscription.request_approved')->where('tenant_id', $tenant->getKey())->exists());
    }

    // ── Notifikasi ─────────────────────────────────────────────────────

    public function test_notification_preferences_skip_and_unconfigured_adapters(): void
    {
        $tenant = $this->makeTenant('toko_ntf');
        $global = $this->centralUser('ntf@toko.test');
        SaasNotificationPreference::create([
            'user_type' => 'global', 'user_id' => $global->getKey(),
            'event' => 'invoice.created', 'channel' => 'email', 'enabled' => false,
        ]);
        $svc = app(NotificationService::class);
        $rows = $svc->dispatch('invoice.created', [
            'tenant' => $tenant, 'email' => 'ntf@toko.test', 'global_user_id' => $global->getKey(),
            'title' => 'Invoice baru', 'body' => 'Isi', 'channels' => ['in_app', 'email', 'webhook'],
        ]);
        $byChannel = collect($rows)->keyBy('channel');
        $this->assertSame('sent', $byChannel['in_app']->status);
        $this->assertSame('skipped', $byChannel['email']->status);
        $this->assertSame('skipped', $byChannel['webhook']->status);

        // Rate limit per event/channel/recipient.
        config(['saas.notification_rate_limit_per_minute' => 1]);
        $svc->dispatch('rate.test', ['tenant' => $tenant, 'title' => 'A', 'channels' => ['in_app'], 'global_user_id' => $global->getKey()]);
        $second = $svc->dispatch('rate.test', ['tenant' => $tenant, 'title' => 'B', 'channels' => ['in_app'], 'global_user_id' => $global->getKey()]);
        $this->assertSame('skipped', $second[0]->status);
    }

    // ── Support Center ─────────────────────────────────────────────────

    public function test_support_center_tenant_and_admin_flow(): void
    {
        $tenant = $this->makeTenant('toko_sup');
        $this->tenantUser('toko_sup', 'sup@toko.test', 'owner');
        $global = $this->centralUser('sup@toko.test');
        $this->membership('toko_sup', $global, 'owner');
        $super = $this->makeSuperadmin();
        $this->loginTenant('toko_sup', 'sup@toko.test');

        $this->get(route('workspace.support'))->assertOk()->assertSee('Support Center', false);
        $this->post(route('workspace.support.store'), [
            'subject' => 'Tidak bisa cetak struk', 'category' => 'aplikasi', 'priority' => 'high',
            'body' => 'Printer tidak merespons.',
        ])->assertRedirect();
        $ticket = SupportTicket::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->get(route('workspace.support.show', $ticket->getKey()))->assertOk()->assertSee('Printer tidak merespons.', false);

        $this->actingAs($super, 'saas')->get('/saas/support')->assertOk()->assertSee('Tidak bisa cetak struk', false);
        $this->actingAs($super, 'saas')->get(route('saas.support.show', $ticket->getKey()))->assertOk();
        $this->actingAs($super, 'saas')->post(route('saas.support.reply', $ticket->getKey()), [
            'body' => 'Balasan publik admin',
        ])->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.support.reply', $ticket->getKey()), [
            'body' => 'Catatan internal rahasia', 'is_internal' => 1,
        ])->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.support.update', $ticket->getKey()), [
            'status' => 'pending', 'priority' => 'high', 'assigned_to_saas_user_id' => $super->getKey(),
        ])->assertSessionHas('success');

        // Tenant melihat balasan publik, TIDAK melihat catatan internal.
        $this->app['auth']->shouldUse('web');
        $this->get(route('workspace.support.show', $ticket->getKey()))
            ->assertOk()->assertSee('Balasan publik admin', false)->assertDontSee('Catatan internal rahasia', false);

        // KB artikel + akses tenant.
        $this->actingAs($super, 'saas')->post(route('saas.support.kb.store'), [
            'title' => 'Cara reset printer', 'category' => 'aplikasi', 'body' => 'Matikan lalu nyalakan printer.',
        ])->assertSessionHas('success');
        $article = KnowledgeBaseArticle::where('title', 'Cara reset printer')->firstOrFail();
        $this->app['auth']->shouldUse('web');
        $this->get(route('workspace.support'))->assertOk()->assertSee('Cara reset printer', false);
        $this->get(route('workspace.kb.show', $article->getKey()))->assertOk()->assertSee('Matikan lalu nyalakan printer.', false);

        // Tenant tutup tiket.
        $this->post(route('workspace.support.close', $ticket->getKey()))->assertSessionHas('success');
        $this->assertSame('closed', $ticket->fresh()->status);
    }

    // ── Reseller, referral & white-label ───────────────────────────────

    public function test_reseller_referral_commission_and_branding(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->post(route('saas.resellers.store'), [
            'name' => 'Mitra Jaya', 'code' => 'mitra', 'email' => 'mitra@test.local',
            'commission_percent' => 10, 'brand_name' => 'Mitra POS', 'primary_color' => '#ff0000',
        ])->assertSessionHas('success');
        $reseller = Reseller::where('code', 'MITRA')->firstOrFail();
        $this->actingAs($super, 'saas')->get('/saas/resellers')->assertOk()->assertSee('Mitra Jaya', false);

        // Registrasi dengan kode referral -> tenant teratribusi.
        $this->post('/daftar', [
            'company_name' => 'PT Referral', 'slug' => 'pt_ref', 'owner_name' => 'Owner',
            'owner_email' => 'ref@test.local', 'password' => 'rahasia123', 'plan_slug' => 'starter',
            'ref' => 'mitra',
        ])->assertOk();
        $tenant = Tenant::where('slug', 'pt_ref')->firstOrFail();
        $this->assertSame($reseller->getKey(), (int) $tenant->reseller_id);

        // Invoice lunas -> komisi pending.
        $sub = $tenant->activeSubscription;
        $invoice = app(\App\Services\Saas\BillingService::class)->createInvoice($sub, 100000, 7, null, 0, null, 'manual', $super->getKey());
        $payment = $invoice->payments()->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.billing.verify', $payment->getKey()))->assertSessionHas('success');
        $commission = ResellerCommission::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->assertSame(10000, (int) $commission->amount);
        $this->assertSame('pending', $commission->status);
        $this->actingAs($super, 'saas')->post(route('saas.resellers.commissions.approve', $commission->getKey()))->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.resellers.commissions.pay', $commission->getKey()))->assertSessionHas('success');
        $this->assertSame('paid', $commission->fresh()->status);
        $this->actingAs($super, 'saas')->post(route('saas.resellers.payouts.store'), [
            'reseller_id' => $reseller->getKey(), 'amount' => 10000, 'method' => 'transfer', 'reference' => 'TRX-1',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('reseller_payouts', ['reseller_id' => $reseller->getKey(), 'amount' => 10000], 'central');

        // Branding publik (white-label).
        $this->getJson('/api/core/v1/branding/MITRA')->assertOk()
            ->assertJsonPath('data.brand_name', 'Mitra POS')
            ->assertJsonPath('data.primary_color', '#ff0000');
        $this->getJson('/api/core/v1/branding/TIDAKADA')->assertNotFound();

        // User role reseller bisa login ke dashboard reseller.
        $role = SaasRole::firstOrCreate(['slug' => 'reseller'], ['name' => 'Reseller']);
        $resellerUser = SaasUser::create([
            'name' => 'User Mitra', 'email' => 'mitra-user@test.local', 'password' => 'password123',
            'saas_role_id' => $role->getKey(), 'active' => true, 'email_verified_at' => now(),
        ]);
        $reseller->update(['user_id' => $resellerUser->getKey()]);
        $this->actingAs($resellerUser, 'saas')->get('/reseller')->assertOk()
            ->assertSee('MITRA', false)->assertSee('10,000', false);
        // User tenant biasa (customer) tidak boleh ke /reseller.
        $custRole = SaasRole::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer']);
        $cust = SaasUser::create([
            'name' => 'Cust', 'email' => 'cust-r@test.local', 'password' => 'password123',
            'saas_role_id' => $custRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($cust, 'saas')->get('/reseller')->assertForbidden();
    }

    // ── Staff RBAC & MFA admin ─────────────────────────────────────────

    public function test_staff_roles_permissions_and_login_history(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true])->assertSuccessful();
        $financeRole = SaasRole::where('slug', 'finance')->firstOrFail();
        $finance = SaasUser::create([
            'name' => 'Finance', 'email' => 'fin@test.local', 'password' => 'password123',
            'saas_role_id' => $financeRole->getKey(), 'active' => true, 'email_verified_at' => now(),
        ]);
        $this->assertTrue($finance->hasPermission('billing.view'));
        $this->assertFalse($finance->hasPermission('staff.manage'));

        $this->actingAs($finance, 'saas')->get('/saas/billing')->assertOk();
        $this->actingAs($finance, 'saas')->get('/saas/staff')->assertForbidden();
        $this->actingAs($finance, 'saas')->get('/saas/products')->assertForbidden();
        $this->actingAs($finance, 'saas')->post(route('saas.billing.coupons.store'), [
            'code' => 'FIN5', 'type' => 'fixed', 'value' => 5000,
        ])->assertSessionHas('success');

        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/staff')->assertOk();
        $this->actingAs($super, 'saas')->post(route('saas.staff.store'), [
            'name' => 'Support 1', 'email' => 'support1@test.local', 'password' => 'password123',
            'role_slug' => 'support', 'active' => 1,
        ])->assertSessionHas('success');
        $support = SaasUser::where('email', 'support1@test.local')->firstOrFail();
        $this->assertTrue($support->hasPermission('support.manage'));
        $this->assertFalse($support->hasPermission('billing.manage'));

        // Update permission role support: tambah billing.view.
        $supportRole = SaasRole::where('slug', 'support')->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.staff.roles.permissions', $supportRole->getKey()), [
            'permissions' => ['support.manage', 'billing.view'],
        ])->assertSessionHas('success');
        $this->assertTrue($support->fresh()->hasPermission('billing.view'));

        // Login history staf tercatat lewat route login.
        $this->actingAs($super, 'saas')->post(route('saas.logout'));
        $this->post('/saas/masuk', ['email' => 'fin@test.local', 'password' => 'password123'])->assertRedirect('/saas');
        $this->assertTrue(LoginHistory::where('user_type', 'saas')->where('email', 'fin@test.local')->where('event', 'login')->exists());
        $this->post('/saas/keluar')->assertRedirect('/saas/masuk');
        $this->assertTrue(LoginHistory::where('user_type', 'saas')->where('email', 'fin@test.local')->where('event', 'logout')->exists());
    }

    public function test_saas_admin_mfa_enable_challenge_and_verify(): void
    {
        $super = $this->makeSuperadmin();
        $this->post('/saas/masuk', ['email' => $super->email, 'password' => 'password123'])->assertRedirect('/saas');
        $this->assertAuthenticated('saas');

        $this->get('/saas/keamanan')->assertOk();
        $secret = session('saas.mfa_enroll');
        $this->assertNotEmpty($secret);
        $this->post(route('saas.security.mfa.enable'), [
            'code' => \App\Support\Totp::codeAt($secret, time()),
        ])->assertOk();
        $this->assertTrue($super->fresh()->mfa_enabled);

        $this->post(route('saas.logout'));
        $this->assertGuest('saas');
        $this->post('/saas/masuk', ['email' => $super->email, 'password' => 'password123'])
            ->assertRedirect(route('saas.mfa.challenge'));
        $this->assertGuest('saas');
        $this->post(route('saas.mfa.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('saas.mfa.verify'), [
            'code' => \App\Support\Totp::codeAt($super->fresh()->mfa_secret, time()),
        ])->assertRedirect('/saas');
        $this->assertAuthenticated('saas');
    }

    // ── Kuota API, pre-backup, login history central ───────────────────

    public function test_api_quota_enforced_per_plan(): void
    {
        $tenant = $this->makeTenant('toko_quota');
        $this->tenantUser('toko_quota', 'quota@toko.test', 'owner');
        $global = $this->centralUser('quota@toko.test');
        $this->membership('toko_quota', $global, 'owner');
        app(ProductRegistryService::class)->ensureDefaults();
        $tenant->activeSubscription->plan->update(['api_quota_monthly' => 2]);

        $res = $this->postJson('/api/v1/login', ['email' => 'quota@toko.test', 'password' => 'password']);
        $res->assertOk();
        $token = $res->json('token');
        $headers = ['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_quota'];

        $this->withHeaders($headers)->getJson('/api/core/v1/context')
            ->assertOk()->assertHeader('X-Api-Quota-Limit', '2');
        $this->withHeaders($headers)->getJson('/api/core/v1/context')->assertOk();
        $this->withHeaders($headers)->getJson('/api/core/v1/context')
            ->assertStatus(402)->assertJsonPath('code', 'API_QUOTA_EXCEEDED');
    }

    public function test_tenant_migrate_creates_pre_backup_by_default(): void
    {
        $tenant = $this->makeTenant('toko_preb');
        $dir = storage_path('app/backups/toko_preb');
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        $this->artisan('saas:tenant-migrate', ['--tenant' => 'toko_preb'])->assertSuccessful();
        $files = glob($dir.'/*.enc') ?: [];
        $this->assertNotEmpty($files, 'Pre-backup terenkripsi harus dibuat sebelum migrasi.');
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_central_login_and_logout_history_recorded(): void
    {
        $this->makeTenant('toko_hist');
        $this->tenantUser('toko_hist', 'hist@toko.test');
        $user = $this->centralUser('hist@toko.test');
        $this->membership('toko_hist', $user);

        $this->post('/login', ['email' => 'hist@toko.test', 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->assertTrue(LoginHistory::where('user_type', 'central')->where('email', 'hist@toko.test')->where('event', 'login')->exists());
        $this->assertTrue(LoginHistory::where('user_type', 'central')->where('email', 'hist@toko.test')->where('event', 'enter_tenant')->exists());
        $this->post('/logout')->assertRedirect('/login');
        $this->assertTrue(LoginHistory::where('user_type', 'central')->where('email', 'hist@toko.test')->where('event', 'logout')->exists());
    }
}
