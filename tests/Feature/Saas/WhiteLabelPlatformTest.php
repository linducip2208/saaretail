<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Reseller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantBrandingProfile;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\Domain\DomainVerificationResolver;
use App\Services\Saas\WhiteLabelService;
use App\Services\Saas\TenantDatabaseManager;
use App\Support\Saas\TenantContext;
use Illuminate\Support\Facades\DB;

class WhiteLabelPlatformTest extends SaasTestCase
{
    private object $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new class implements DomainVerificationResolver {
            public array $records = [];
            public function txtRecords(string $domain): array { return $this->records; }
        };
        $this->app->instance(DomainVerificationResolver::class, $this->resolver);
        $this->app->forgetInstance(WhiteLabelService::class);
    }

    private function tenantUser(string $slug, string $email, string $role = 'owner'): void
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'User', 'email' => $email, 'password' => bcrypt('password'),
                    'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
    }

    private function member(string $slug, string $email, string $role = 'owner'): GlobalUser
    {
        $this->tenantUser($slug, $email, $role === 'cashier' ? 'kasir' : 'owner');
        $global = GlobalUser::create(['name' => 'User', 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        TenantMembership::create([
            'tenant_id' => Tenant::where('slug', $slug)->firstOrFail()->getKey(),
            'global_user_id' => $global->getKey(), 'role' => $role,
            'active' => true, 'accepted_at' => now(),
        ]);

        return $global;
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_reseller_white_label_crud_domain_verification_and_public_branding(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/resellers')->assertOk()
            ->assertSee('White-Label', false)->assertSee('Custom domain', false);

        $this->actingAs($super, 'saas')->post(route('saas.resellers.store'), [
            'name' => 'PT Maju Teknologi', 'code' => 'maju', 'email' => 'partner@maju.id',
            'commission_percent' => 15, 'brand_name' => 'MajuPOS', 'brand_tagline' => 'POS untuk UMKM',
            'brand_description' => 'Solusi POS lengkap', 'logo_url' => 'https://maju.id/logo.png',
            'favicon_url' => 'https://maju.id/favicon.ico', 'login_background_url' => 'https://maju.id/bg.jpg',
            'primary_color' => '#0ea5e9', 'secondary_color' => '#111827', 'accent_color' => '#f59e0b',
            'email_from_name' => 'MajuPOS', 'email_from_address' => 'no-reply@maju.id',
            'email_footer' => '© MajuPOS', 'support_email' => 'support@maju.id', 'support_phone' => '08123',
            'website_url' => 'https://maju.id', 'invoice_prefix' => 'MJ',
            'custom_domain' => 'pos.maju.id', 'white_label_enabled' => 1, 'hide_platform_branding' => 1, 'active' => 1,
        ])->assertSessionHas('success');

        $reseller = Reseller::where('code', 'MAJU')->firstOrFail();
        $this->assertNotNull($reseller->custom_domain_token);
        $this->assertNull($reseller->custom_domain_verified_at);
        $this->assertTrue($reseller->white_label_enabled);
        $this->assertTrue($reseller->hide_platform_branding);

        // Public branding by code.
        $this->getJson('/api/core/v1/branding/MAJU')->assertOk()
            ->assertJsonPath('data.reseller_code', 'MAJU')
            ->assertJsonPath('data.brand_name', 'MajuPOS')
            ->assertJsonPath('data.primary_color', '#0ea5e9')
            ->assertJsonPath('data.hide_platform_branding', true)
            ->assertJsonPath('data.support_email', 'support@maju.id');

        // Domain belum terverifikasi -> 404.
        $this->getJson('/api/core/v1/branding/domain/pos.maju.id')->assertNotFound();

        // Verify gagal tanpa TXT.
        $this->resolver->records = ['v=spf1 -all'];
        $this->actingAs($super, 'saas')->post(route('saas.resellers.verify-domain', $reseller->getKey()))->assertSessionHas('error');
        $this->assertNull($reseller->fresh()->custom_domain_verified_at);

        // Verify sukses dengan TXT yang benar.
        $this->resolver->records = ['saas-verify='.$reseller->custom_domain_token];
        $this->actingAs($super, 'saas')->post(route('saas.resellers.verify-domain', $reseller->getKey()))->assertSessionHas('success');
        $this->assertNotNull($reseller->fresh()->custom_domain_verified_at);
        $this->getJson('/api/core/v1/branding/domain/pos.maju.id')->assertOk()
            ->assertJsonPath('data.source', 'reseller')
            ->assertJsonPath('data.brand_name', 'MajuPOS');

        // Well-known verification endpoint.
        $token = $reseller->fresh()->custom_domain_token;
        $this->get('/.well-known/saas-domain-verification/'.$token)->assertOk()->assertSee('saas-verify='.$token, false);
        $this->get('/.well-known/saas-domain-verification/token-tidak-ada')->assertNotFound();

        // Domain invalid ditolak.
        $this->actingAs($super, 'saas')->patch(route('saas.resellers.update', $reseller->getKey()), [
            'name' => 'PT Maju Teknologi', 'code' => 'MAJU', 'commission_percent' => 15,
            'custom_domain' => 'bukan domain!!',
        ])->assertSessionHasErrors('custom_domain');

        // Ganti domain -> token baru + verifikasi reset.
        $oldToken = $token;
        $this->actingAs($super, 'saas')->patch(route('saas.resellers.update', $reseller->getKey()), [
            'name' => 'PT Maju Teknologi', 'code' => 'MAJU', 'commission_percent' => 15,
            'custom_domain' => 'kasir.maju.id', 'white_label_enabled' => 1, 'active' => 1,
        ])->assertSessionHas('success');
        $reseller->refresh();
        $this->assertNotSame($oldToken, $reseller->custom_domain_token);
        $this->assertNull($reseller->custom_domain_verified_at);
        $this->assertTrue(SaasAuditLog::where('action', 'reseller.domain_verify')->exists());
    }

    public function test_white_label_runtime_brand_service_and_custom_domain_login(): void
    {
        $tenant = $this->makeTenant('toko_wlrun');
        TenantBrandingProfile::create([
            'tenant_id' => $tenant->getKey(), 'display_name' => 'Toko Runtime',
            'logo_url' => 'https://cdn.runtime.id/logo.png', 'favicon_url' => 'https://cdn.runtime.id/fav.ico',
            'primary_color' => '#dc2626', 'secondary_color' => '#0f172a', 'accent_color' => '#f59e0b',
            'custom_domain' => 'app.runtime.id', 'domain_verified_at' => now(), 'active' => true,
        ]);

        // Host custom domain terverifikasi → ResolveTenant memilih tenant & login menampilkan brand.
        $this->get('http://app.runtime.id/login')->assertOk()
            ->assertSee('Toko Runtime', false)
            ->assertSee('https://cdn.runtime.id/logo.png', false)
            ->assertSee('#DC2626', false);

        // BrandService runtime (chrome UI/app) memakai brand white-label di konteks tenant.
        TenantContext::set($tenant->fresh());
        try {
            $this->assertSame('Toko Runtime', \App\Services\BrandService::name());
            $this->assertSame('#DC2626', \App\Services\BrandService::color('primary_color'));
            $this->assertSame('https://cdn.runtime.id/logo.png', \App\Services\BrandService::logoUrl());
            $api = \App\Services\BrandService::toApiArray();
            $this->assertSame('Toko Runtime', $api['business_name']);
            $this->assertSame('tenant', $api['white_label_source']);
        } finally {
            TenantContext::clear();
        }
    }

    public function test_tenant_branding_override_fallback_cross_company_and_pdf(): void
    {
        $reseller = Reseller::create([
            'name' => 'Partner', 'code' => 'PARTNER', 'commission_percent' => 10,
            'brand_name' => 'PartnerPOS', 'primary_color' => '#7c3aed', 'white_label_enabled' => true, 'active' => true,
        ]);
        $tenantA = $this->makeTenant('toko_wl_a');
        $tenantA->update(['reseller_id' => $reseller->getKey()]);
        $tenantB = $this->makeTenant('toko_wl_b');
        $service = app(WhiteLabelService::class);

        // Fallback ke reseller.
        $brandA = $service->brandForTenant($tenantA->fresh());
        $this->assertSame('reseller', $brandA['source']);
        $this->assertSame('PartnerPOS', $brandA['brand_name']);
        // Tenant tanpa reseller -> default company.
        $brandB = $service->brandForTenant($tenantB->fresh());
        $this->assertSame('default', $brandB['source']);
        $this->assertSame('Toko toko_wl_b', $brandB['brand_name']);

        // Owner A mengatur branding tenant (override reseller).
        $this->member('toko_wl_a', 'wl@toko.test');
        $this->loginTenant('toko_wl_a', 'wl@toko.test');
        $this->get('/app/workspace')->assertOk()->assertSee('White-Label', false)->assertSee('PartnerPOS', false);
        $this->post(route('workspace.branding.update'), [
            'display_name' => 'Toko A Brand', 'logo_url' => 'https://a.id/logo.png',
            'primary_color' => '#dc2626', 'secondary_color' => '#0f172a', 'accent_color' => '#f97316',
            'email_from_name' => 'Toko A', 'email_from_address' => 'no-reply@a.id',
            'email_footer' => 'Footer Toko A', 'invoice_prefix' => 'TA',
            'custom_domain' => 'app.tokoa.id', 'hide_platform_branding' => 1, 'active' => 1,
        ])->assertSessionHas('success');
        $profileA = TenantBrandingProfile::where('tenant_id', $tenantA->getKey())->firstOrFail();
        $this->assertSame('Toko A Brand', $profileA->display_name);
        $this->assertNotNull($profileA->domain_token);
        $brandA = $service->brandForTenant($tenantA->fresh());
        $this->assertSame('tenant', $brandA['source']);
        $this->assertSame('Toko A Brand', $brandA['brand_name']);
        $this->assertSame('#dc2626', $brandA['primary_color']);

        // Domain tenant belum verified -> 404, setelah verify -> 200.
        $this->getJson('/api/core/v1/branding/domain/app.tokoa.id')->assertNotFound();
        $this->resolver->records = ['saas-verify='.$profileA->domain_token];
        $this->post(route('workspace.branding.verify-domain'))->assertSessionHas('success');
        $this->assertNotNull($profileA->fresh()->domain_verified_at);
        $this->getJson('/api/core/v1/branding/domain/app.tokoa.id')->assertOk()
            ->assertJsonPath('data.source', 'tenant')->assertJsonPath('data.brand_name', 'Toko A Brand');
        $this->getJson('/api/core/v1/branding/resolve?tenant=toko_wl_a')->assertOk()
            ->assertJsonPath('data.brand_name', 'Toko A Brand');

        // Cross-company: tenant B tidak terpengaruh dan tidak bisa mengubah profil A.
        $this->assertSame('Toko toko_wl_b', $service->brandForTenant($tenantB->fresh())['brand_name']);
        $this->assertNull(TenantBrandingProfile::where('tenant_id', $tenantB->getKey())->first());
        $this->post('/logout');
        $this->member('toko_wl_b', 'wl2@toko.test');
        $this->loginTenant('toko_wl_b', 'wl2@toko.test');
        $this->post(route('workspace.branding.update'), [
            'display_name' => 'Toko B Brand', 'custom_domain' => 'app.tokob.id', 'active' => 1,
        ])->assertSessionHas('success');
        $this->assertSame('Toko A Brand', $profileA->fresh()->display_name);
        $this->assertSame('app.tokoa.id', $profileA->fresh()->custom_domain);
        $this->assertSame('app.tokob.id', TenantBrandingProfile::where('tenant_id', $tenantB->getKey())->value('custom_domain'));

        // Non-manager ditolak.
        $this->post('/logout');
        $this->member('toko_wl_b', 'kasir2@toko.test', 'cashier');
        $this->loginTenant('toko_wl_b', 'kasir2@toko.test');
        $this->post(route('workspace.branding.update'), ['display_name' => 'Hack'])->assertForbidden();
        $this->post(route('workspace.branding.verify-domain'))->assertForbidden();

        // Branding diterapkan di invoice PDF dan report PDF.
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $tenantA->activeSubscription->getKey(), 'number' => 'INV-WL-1',
            'amount' => 99000, 'status' => 'pending', 'due_at' => now()->addDay(),
        ]);
        $invoice->load('subscription.tenant', 'subscription.plan');
        $html = view('saas.invoice-pdf', ['invoice' => $invoice, 'brand' => $brandA])->render();
        $this->assertStringContainsString('Toko A Brand', $html);
        $this->assertStringContainsString('TA-INV-WL-1', $html);
        $this->assertStringContainsString('Footer Toko A', $html);
        $this->assertStringNotContainsString('Dikelola dengan SAAS CORE', $html);
        $reportHtml = view('reports.pdf', ['report' => [
            'key' => 'test', 'title' => 'Test Report', 'columns' => ['A'], 'rows' => [[1]],
            'meta' => ['generated_at' => now()->toIso8601String(), 'company' => 'Toko A'],
            'orientation' => 'portrait',
        ], 'brand' => $brandA])->render();
        $this->assertStringContainsString('Toko A Brand', $reportHtml);
        $this->assertStringContainsString('#dc2626', $reportHtml);

        // Route PDF invoice nyata mengembalikan PDF valid.
        $super = $this->makeSuperadmin();
        $pdf = $this->actingAs($super, 'saas')->get(route('saas.billing.invoice.pdf', $invoice->getKey()));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
