<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\CompanyApiKey;
use App\Models\Saas\CompanyWebhook;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\LoginHistory;
use App\Models\Saas\ProductLicense;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\User;
use App\Services\Saas\LoginHistoryService;
use App\Services\Saas\ProductLicenseService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class InternalGapClosureTest extends SaasTestCase
{
    private function ensureTenantUser(string $slug, string $email, string $role = 'owner'): Tenant
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'User '.$role, 'email' => $email, 'password' => bcrypt('password'),
                    'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $user = User::where('email', $email)->firstOrFail();
            if ($role === 'owner') {
                $user->roles()->sync(\App\Models\Role::where('slug', 'owner')->pluck('id'));
            }
        } finally {
            $db->restoreCentral();
        }
        $global = GlobalUser::firstOrCreate(
            ['email' => $email],
            ['name' => 'User '.$role, 'password' => 'password', 'email_verified_at' => now()]
        );
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
            ['role' => $role === 'owner' ? 'owner' : 'cashier', 'active' => true, 'accepted_at' => now()]
        );

        return $tenant;
    }

    private function loginTenant(string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_registration_rejects_honeypot_and_too_fast_form(): void
    {
        $this->get('/daftar')->assertOk()
            ->assertSee('name="website"', false)
            ->assertSee('name="_form_token"', false);

        $payload = [
            'company_name' => 'Toko Spam', 'slug' => 'toko_spam',
            'owner_name' => 'Spam', 'owner_email' => 'spam@toko.test',
            'password' => 'rahasia123', 'plan_slug' => 'starter',
        ];
        $this->post('/daftar', $payload + ['website' => 'https://spam.example'])
            ->assertSessionHasErrors('company_name');
        $this->assertDatabaseMissing('tenants', ['slug' => 'toko_spam'], 'central');

        $this->post('/daftar', $payload + ['_form_token' => Crypt::encryptString(now()->timestamp)])
            ->assertSessionHasErrors('company_name');
        $this->assertDatabaseMissing('tenants', ['slug' => 'toko_spam'], 'central');

        $this->post('/daftar', $payload + [
            'website' => '',
            '_form_token' => Crypt::encryptString(now()->subSeconds(5)->timestamp),
        ])->assertOk();
        $this->assertDatabaseHas('tenants', ['slug' => 'toko_spam'], 'central');
    }

    public function test_tenant_login_history_page_shows_only_current_user_history(): void
    {
        $tenant = $this->makeTenant('toko_hist');
        $this->ensureTenantUser('toko_hist', 'owner@hist.test');
        $this->ensureTenantUser('toko_hist', 'kasir@hist.test', 'kasir');

        $history = app(LoginHistoryService::class);
        $history->record('central', null, 'owner@hist.test', 'login', true, $tenant->getKey(), null);
        LoginHistory::create([
            'user_type' => 'central', 'email' => 'owner@hist.test', 'ip' => '10.9.9.9',
            'device' => 'Mobile - Chrome - Android', 'event' => 'login', 'success' => true, 'created_at' => now(),
        ]);
        LoginHistory::create([
            'user_type' => 'central', 'email' => 'kasir@hist.test', 'ip' => '8.8.8.8',
            'device' => 'Desktop - Firefox - Linux', 'event' => 'login', 'success' => true, 'created_at' => now(),
        ]);

        $this->loginTenant('owner@hist.test');
        $this->get('/app/team/keamanan')->assertOk()
            ->assertSee('Riwayat login saya', false)
            ->assertSee('10.9.9.9', false)
            ->assertSee('Mobile - Chrome - Android', false)
            ->assertDontSee('8.8.8.8', false)
            ->assertDontSee('Desktop - Firefox - Linux', false);
        $this->get('/app/team/users')->assertOk()->assertSee('/app/team/keamanan', false);
    }

    public function test_webhook_secret_shown_once_and_can_be_rotated_with_tenant_isolation(): void
    {
        $tenant = $this->makeTenant('toko_wh');
        $this->ensureTenantUser('toko_wh', 'owner@wh.test');
        $this->loginTenant('owner@wh.test');

        $res = $this->post(route('workspace.webhooks.store'), [
            'url' => 'https://contoh.id/webhook', 'events' => 'sale.completed',
        ]);
        $res->assertSessionHas('success')->assertSessionHas('webhook_secret_plain');
        $created = $res->getSession()->get('webhook_secret_plain');
        $webhook = CompanyWebhook::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->assertSame($created, Crypt::decryptString($webhook->secret_enc));
        $this->assertStringStartsWith('whsec_', $created);

        $rotate = $this->post(route('workspace.webhooks.rotate', $webhook->getKey()));
        $rotate->assertSessionHas('success')->assertSessionHas('webhook_secret_plain');
        $rotated = $rotate->getSession()->get('webhook_secret_plain');
        $this->assertNotSame($created, $rotated);
        $this->assertSame($rotated, Crypt::decryptString($webhook->fresh()->secret_enc));
        $this->assertTrue(SaasAuditLog::where('action', 'company.webhook_secret_rotated')->exists());

        // Tenant lain tidak boleh merotasi webhook tenant ini.
        $other = $this->makeTenant('toko_wh_lain');
        $this->ensureTenantUser('toko_wh_lain', 'owner@whlain.test');
        $this->post('/logout');
        $this->loginTenant('owner@whlain.test');
        $this->post(route('workspace.webhooks.rotate', $webhook->getKey()))->assertNotFound();

        // Non-manager tidak boleh merotasi.
        $this->post('/logout');
        $this->ensureTenantUser('toko_wh', 'kasir@wh.test', 'kasir');
        $this->loginTenant('kasir@wh.test');
        $this->post(route('workspace.webhooks.rotate', $webhook->getKey()))->assertForbidden();
    }

    public function test_core_api_rate_limit_is_per_key_and_configurable(): void
    {
        $tenant = $this->makeTenant('toko_rl');
        $plainA = 'sk_live_'.str_repeat('b', 48);
        $plainB = 'sk_live_'.str_repeat('c', 48);
        $keyA = CompanyApiKey::create([
            'tenant_id' => $tenant->getKey(), 'name' => 'Key A',
            'key_prefix' => substr($plainA, 0, 14), 'key_hash' => hash('sha256', $plainA),
            'abilities' => ['*'], 'rate_limit_per_minute' => 2,
        ]);
        CompanyApiKey::create([
            'tenant_id' => $tenant->getKey(), 'name' => 'Key B',
            'key_prefix' => substr($plainB, 0, 14), 'key_hash' => hash('sha256', $plainB),
            'abilities' => ['*'], 'rate_limit_per_minute' => 5,
        ]);

        $this->withHeaders(['X-Api-Key' => $plainA])->getJson('/api/core/v1/integration/context')
            ->assertOk()->assertHeader('X-RateLimit-Limit', '2')->assertHeader('X-RateLimit-Remaining', '1');
        $this->withHeaders(['X-Api-Key' => $plainA])->getJson('/api/core/v1/integration/context')
            ->assertOk()->assertHeader('X-RateLimit-Remaining', '0');
        $this->withHeaders(['X-Api-Key' => $plainA])->getJson('/api/core/v1/integration/context')
            ->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED')->assertHeader('X-RateLimit-Limit', '2');

        // Bucket key B terpisah dan limitnya sendiri.
        $this->withHeaders(['X-Api-Key' => $plainB])->getJson('/api/core/v1/integration/context')
            ->assertOk()->assertHeader('X-RateLimit-Limit', '5')->assertHeader('X-RateLimit-Remaining', '4');
    }

    public function test_cms_seo_audit_scores_optimized_and_incomplete_content(): void
    {
        $super = $this->makeSuperadmin();
        \App\Models\Saas\SaasCmsPage::create([
            'slug' => 'panduan-pos', 'title' => 'Panduan POS Retail Modern',
            'content' => '<p>'.str_repeat('panduan kasir dan stok barang ', 120).'</p>',
            'cover_image_url' => 'https://cdn.contoh.id/cover.jpg',
            'meta_title' => 'Panduan Lengkap POS Retail Modern untuk Toko',
            'meta_description' => 'Panduan lengkap memilih dan memakai POS retail modern untuk mengelola kasir, stok, laporan, dan pelanggan toko Anda.',
            'status' => 'published', 'published_at' => now(),
        ]);
        \App\Models\Saas\SaasCmsPost::create([
            'slug' => 'artikel-tipis', 'title' => 'Artikel Tipis', 'content' => '<p>Pendek.</p>',
            'status' => 'draft',
        ]);

        $res = $this->actingAs($super, 'saas')->get(route('saas.cms.seo-audit'));
        $res->assertOk()
            ->assertSee('Audit SEO Konten', false)
            ->assertSee('Panduan Lengkap POS Retail Modern untuk Toko', false)
            ->assertSee('Artikel Tipis', false)
            ->assertSee('Meta description kosong.', false)
            ->assertSee('Konten tipis', false);

        $audit = app(\App\Services\Saas\CmsSeoAuditService::class)->audit();
        $optimized = collect($audit['items'])->firstWhere('slug', 'panduan-pos');
        $thin = collect($audit['items'])->firstWhere('slug', 'artikel-tipis');
        $this->assertSame(100, $optimized['score']);
        $this->assertLessThan(100, $thin['score']);
        $this->assertSame(2, $audit['summary']['total']);
        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk()->assertSee('Audit SEO', false);
    }

    public function test_saas_queue_monitor_lists_failed_jobs_and_can_forget(): void
    {
        $super = $this->makeSuperadmin();
        $uuid = (string) \Illuminate\Support\Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid, 'connection' => 'database', 'queue' => 'default',
            'payload' => '{}', 'exception' => 'Demo job gagal: exception test',
            'failed_at' => now(),
        ]);

        $this->actingAs($super, 'saas')->get(route('saas.queue'))->assertOk()
            ->assertSee('Antrian &amp; Failed Jobs', false)
            ->assertSee($uuid, false)
            ->assertSee('Demo job gagal', false);

        $this->actingAs($super, 'saas')->delete(route('saas.queue.forget', $uuid))->assertRedirect();
        $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);
        $this->assertTrue(SaasAuditLog::where('action', 'queue.forgotten')->exists());
    }

    public function test_prepaid_wallet_topup_and_auto_pay_invoice(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_wallet');
        $sub = $tenant->activeSubscription;
        $this->assertNotNull($sub);

        $this->actingAs($super, 'saas')->post(route('saas.wallets.topup'), [
            'tenant_id' => $tenant->getKey(), 'amount' => 150000, 'note' => 'Top-up awal',
        ])->assertRedirect()->assertSessionHas('success');
        $wallet = \App\Models\Saas\TenantWallet::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->assertSame(150000, (int) $wallet->balance);
        $this->assertDatabaseHas('tenant_wallet_transactions', [
            'tenant_id' => $tenant->getKey(), 'type' => 'topup', 'amount' => 150000, 'balance_after' => 150000,
        ], 'central');

        $billing = app(\App\Services\Saas\BillingService::class);
        // Invoice 50rb -> otomatis lunas dari wallet.
        $invoice = $billing->createInvoice($sub->fresh(), 50000, 7, null, 0, 'Tagihan bulanan');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(100000, (int) $wallet->fresh()->balance);
        $this->assertDatabaseHas('subscription_payments', [
            'subscription_invoice_id' => $invoice->getKey(), 'provider_code' => 'wallet', 'status' => 'verified', 'amount' => 50000,
        ], 'central');
        $this->assertTrue(\App\Models\Saas\TenantWalletTransaction::where('tenant_id', $tenant->getKey())->where('type', 'payment')->where('amount', -50000)->exists());

        // Invoice melebihi saldo -> tetap pending, saldo tidak berubah.
        $big = $billing->createInvoice($sub->fresh(), 200000, 7, null, 0, 'Tagihan besar');
        $this->assertSame('pending', $big->fresh()->status);
        $this->assertSame(100000, (int) $wallet->fresh()->balance);

        // Workspace tenant menampilkan saldo wallet.
        $this->ensureTenantUser('toko_wallet', 'owner@wallet.test');
        $this->loginTenant('owner@wallet.test');
        $this->get('/app/workspace')->assertOk()->assertSee('Saldo Wallet Prabayar', false)->assertSee('100.000', false);
        $this->actingAs($super, 'saas')->get(route('saas.billing'))->assertOk()->assertSee('Wallet Prabayar Tenant', false)->assertSee('Top-up Wallet', false);
    }

    public function test_reseller_multi_tier_override_commission_and_auto_payout(): void
    {
        $tenant = $this->makeTenant('toko_res');
        $parent = \App\Models\Saas\Reseller::create([
            'name' => 'Reseller Pusat', 'code' => 'PUSAT', 'commission_percent' => 5, 'active' => true,
        ]);
        $child = \App\Models\Saas\Reseller::create([
            'name' => 'Reseller Cabang', 'code' => 'CABANG', 'commission_percent' => 10, 'active' => true,
            'parent_reseller_id' => $parent->getKey(), 'parent_commission_percent' => 3,
        ]);
        $tenant->update(['reseller_id' => $child->getKey()]);
        $sub = $tenant->activeSubscription;

        $billing = app(\App\Services\Saas\BillingService::class);
        $invoice = $billing->createInvoice($sub->fresh(), 100000, 7, null, 0, 'Langganan');
        $this->assertSame('pending', $invoice->fresh()->status);
        $payment = $invoice->payments()->where('status', 'pending')->firstOrFail();
        $billing->verifyPayment($payment);
        $this->assertSame('paid', $invoice->fresh()->status);

        $childComm = \App\Models\Saas\ResellerCommission::where('subscription_invoice_id', $invoice->getKey())
            ->where('reseller_id', $child->getKey())->firstOrFail();
        $parentComm = \App\Models\Saas\ResellerCommission::where('subscription_invoice_id', $invoice->getKey())
            ->where('reseller_id', $parent->getKey())->firstOrFail();
        $this->assertSame(10000, (int) $childComm->amount);
        $this->assertSame(3000, (int) $parentComm->amount);
        $this->assertSame('pending', $childComm->status);

        $svc = app(\App\Services\Saas\ResellerService::class);
        $svc->approve($childComm);
        $svc->approve($parentComm);
        $stats = $svc->autoPayoutApproved();
        $this->assertSame(2, $stats['payouts']);
        $this->assertSame(2, $stats['commissions']);
        $this->assertSame(13000, $stats['total']);
        $this->assertSame('paid', $childComm->fresh()->status);
        $this->assertSame('paid', $parentComm->fresh()->status);
        $this->assertDatabaseHas('reseller_payouts', ['reseller_id' => $child->getKey(), 'amount' => 10000, 'method' => 'auto_payout'], 'central');
        $this->assertDatabaseHas('reseller_payouts', ['reseller_id' => $parent->getKey(), 'amount' => 3000, 'method' => 'auto_payout'], 'central');

        // Update lewat admin dengan parent valid + tolak parent diri sendiri saat create? Cek form index render.
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get(route('saas.resellers'))->assertOk()
            ->assertSee('Parent reseller', false)->assertSee('Auto payout komisi approved', false);
    }

    public function test_reseller_tenant_quota_pool_blocks_attribution_beyond_quota(): void
    {
        $reseller = \App\Models\Saas\Reseller::create([
            'name' => 'Reseller Kuota', 'code' => 'KUOTA', 'commission_percent' => 10,
            'tenant_quota' => 1, 'active' => true,
        ]);
        $t1 = $this->makeTenant('toko_kuota_1');
        $t2 = $this->makeTenant('toko_kuota_2');
        $svc = app(\App\Services\Saas\ResellerService::class);

        $first = $svc->attribute($t1, 'KUOTA');
        $this->assertSame($reseller->getKey(), $first?->getKey());
        $this->assertSame(0, $svc->remainingTenantQuota($reseller->fresh()));
        $this->assertFalse($svc->canAcceptTenant($reseller));
        // Tenant kedua ditolak diatribusikan (tidak error, tetap tanpa reseller).
        $this->assertNull($svc->attribute($t2, 'KUOTA'));
        $this->assertNull($t2->fresh()->reseller_id);
        $this->assertSame(1, \App\Models\Saas\Tenant::where('reseller_id', $reseller->getKey())->count());
        // Quota sama untuk tenant yang sudah teratribusi = tetap boleh.
        $this->assertTrue($svc->canAcceptTenant($reseller, $t1->fresh()));

        // Reseller tanpa kuota = tanpa batas.
        $reseller->update(['tenant_quota' => null]);
        $this->assertNull($svc->remainingTenantQuota($reseller->fresh()));
        $this->assertSame($reseller->getKey(), $svc->attribute($t2, 'KUOTA')?->getKey());
    }

    public function test_license_grace_period_allows_offline_continuation_until_grace_ends(): void
    {
        $tenant = $this->makeTenant('toko_grace');
        app(ProductRegistryService::class)->ensureDefaults();
        app(ProductRegistryService::class)->activate($tenant->fresh(), 'pos-resto', 'manual');
        $svc = app(ProductLicenseService::class);
        $license = $svc->issue($tenant->fresh(), 'pos-resto', 1, now()->subDay());

        $result = $svc->validate($tenant->fresh(), 'pos-resto', $license->license_key);
        $this->assertTrue($result['valid']);
        $this->assertTrue($result['grace']);
        $this->assertNotNull($result['grace_until']);
        $this->assertNotNull($svc->verifyToken($result['token']));

        $svc->activateDevice($license, 'dev-grace', 'Kasir Grace', 'android');

        // Lewat masa tenggang -> tidak berlaku.
        $license->update(['expires_at' => now()->subDays(30)]);
        $expired = $svc->validate($tenant->fresh(), 'pos-resto', $license->license_key);
        $this->assertFalse($expired['valid']);
        $this->assertSame('LICENSE_EXPIRED', $expired['reason']);
        $this->assertNull($svc->verifyToken($result['token']));
    }
}
