<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\CompanyApiKey;
use App\Models\Saas\CompanyWebhook;
use App\Models\Saas\EventInbox;
use App\Models\Saas\EventOutbox;
use App\Models\Saas\FinancialEntry;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\TenantDatabaseManager;
use App\Services\Saas\EventBusService;
use App\Services\Saas\FinancialReportService;
use App\Services\Saas\ProductRegistryService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EventReportingTest extends SaasTestCase
{
    private function tenantUser(string $slug, string $email): void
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
    }

    private function owner(string $slug, string $email): array
    {
        $this->tenantUser($slug, $email);
        $global = GlobalUser::create(['name' => 'Owner', 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        TenantMembership::create([
            'tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey(),
            'role' => 'owner', 'active' => true, 'accepted_at' => now(),
        ]);
        $res = $this->postJson('/api/v1/login', ['email' => $email, 'password' => 'password']);
        $res->assertOk();

        return [$tenant, $global, $res->json('token')];
    }

    private function sendEvent(string $token, string $slug, string $type, array $data, ?string $eventId = null, string $product = 'pos-retail'): \Illuminate\Testing\TestResponse
    {
        $body = [
            'event_type' => $type,
            'event_id' => $eventId ?: (string) Str::uuid(),
            'occurred_at' => now()->toDateString(),
            'currency' => $data['currency'] ?? 'IDR',
            'outlet_id' => $data['outlet_id'] ?? '1',
            'data' => $data,
        ];
        $raw = json_encode($body);
        $sig = app(EventBusService::class)->sign($raw);

        return $this->call('POST', '/api/core/v1/events', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'HTTP_X_TENANT_SLUG' => $slug,
            'HTTP_X_PRODUCT' => $product,
            'HTTP_X_CORE_SIGNATURE' => $sig,
        ], $raw);
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_event_ingest_idempotent_signed_and_consolidated_report(): void
    {
        $tenant = $this->makeTenant('toko_evt');
        app(ProductRegistryService::class)->ensureDefaults();
        [$tenant, $global, $token] = $this->owner('toko_evt', 'evt@toko.test');

        // Signature salah ditolak.
        $this->withHeaders(['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_evt', 'X-Product' => 'pos-retail', 'X-Core-Signature' => 'salah'])
            ->postJson('/api/core/v1/events', ['event_type' => 'sale.completed'])->assertStatus(401);

        $saleId = (string) Str::uuid();
        $sale = [
            'outlet_id' => '1', 'currency' => 'IDR', 'occurred_at' => now()->toDateString(),
            'gross_sales' => 100000, 'discounts' => 5000, 'tax' => 11000, 'cogs' => 60000,
            'cash_collected' => 90000, 'receivable' => 11000,
        ];
        $this->sendEvent($token, 'toko_evt', 'sale.completed', $sale, $saleId)->assertStatus(202);
        // Duplikat event_id idempoten.
        $this->sendEvent($token, 'toko_evt', 'sale.completed', $sale, $saleId)->assertOk()->assertJsonPath('data.duplicate', true);
        $this->assertSame(1, EventInbox::where('event_id', $saleId)->count());
        $this->assertSame(1, FinancialEntry::where('source_event_id', $saleId)->where('entry_type', 'gross_sales')->count());

        $this->sendEvent($token, 'toko_evt', 'expense.recorded', ['outlet_id' => '1', 'amount' => 20000, 'occurred_at' => now()->toDateString()])->assertStatus(202);
        $this->sendEvent($token, 'toko_evt', 'payment.received', ['outlet_id' => '1', 'amount' => 90000, 'occurred_at' => now()->toDateString()])->assertStatus(202);
        // Event USD tidak dijumlah ke IDR.
        $this->sendEvent($token, 'toko_evt', 'sale.completed', ['outlet_id' => '1', 'currency' => 'USD', 'gross_sales' => 500, 'cogs' => 100, 'operating_expense' => 10, 'occurred_at' => now()->toDateString()])->assertStatus(202);

        $company = Tenant::find($tenant->getKey());
        $report = app(FinancialReportService::class)->consolidated($company, now()->startOfMonth()->toDateString(), now()->toDateString(), 'IDR');
        $this->assertSame('complete', $report['meta']['data_completeness']);
        $this->assertSame(100000.0, $report['totals']['gross_sales']);
        $this->assertSame(5000.0, $report['totals']['discounts']);
        $this->assertSame(95000.0, $report['totals']['net_sales']);
        $this->assertSame(60000.0, $report['totals']['cogs']);
        $this->assertSame(35000.0, $report['totals']['gross_profit']);
        $this->assertSame(20000.0, $report['totals']['operating_expenses']);
        $this->assertSame(15000.0, $report['totals']['net_profit']);
        $this->assertSame(90000.0, $report['totals']['cash_collected']);
        $this->assertContains('USD', $report['meta']['excluded_currencies']);
        $this->assertSame('reconciled_by_source_events', $report['meta']['reconciliation_status']);
    }

    public function test_consolidated_report_converts_foreign_currency_when_rate_available(): void
    {
        $tenant = $this->makeTenant('toko_fxrep');
        app(ProductRegistryService::class)->ensureDefaults();
        \App\Models\ExchangeRate::create(['currency' => 'USD', 'rate' => 16000, 'effective_date' => now()->toDateString()]);
        $productId = Product::where('slug', 'pos-retail')->value('id');
        $service = app(EventBusService::class);
        $today = now()->toDateString();

        // Entri IDR lengkap.
        $service->ingest('sale.completed', [
            'outlet_id' => '1', 'currency' => 'IDR', 'gross_sales' => 100000, 'discounts' => 0,
            'tax' => 11000, 'cogs' => 60000, 'cash_collected' => 100000,
            'occurred_at' => $today,
        ], ['company_tenant_id' => $tenant->getKey(), 'product_id' => $productId]);
        $service->ingest('expense.recorded', [
            'outlet_id' => '1', 'currency' => 'IDR', 'amount' => 5000, 'occurred_at' => $today,
        ], ['company_tenant_id' => $tenant->getKey(), 'product_id' => $productId]);
        // Entri USD dikonversi memakai kurs 16.000 (historis <= tanggal transaksi).
        $service->ingest('sale.completed', [
            'outlet_id' => '1', 'currency' => 'USD', 'gross_sales' => 10, 'discounts' => 0,
            'tax' => 1, 'cogs' => 4, 'cash_collected' => 10,
            'occurred_at' => $today,
        ], ['company_tenant_id' => $tenant->getKey(), 'product_id' => $productId]);
        $service->ingest('expense.recorded', [
            'outlet_id' => '1', 'currency' => 'USD', 'amount' => 1, 'occurred_at' => $today,
        ], ['company_tenant_id' => $tenant->getKey(), 'product_id' => $productId]);

        $report = app(FinancialReportService::class)->consolidated(
            $tenant->fresh(), now()->startOfMonth()->toDateString(), $today, 'IDR'
        );
        $this->assertSame(260000.0, $report['totals']['gross_sales']);
        $this->assertSame(124000.0, $report['totals']['cogs']); // 60.000 + 4*16.000
        $this->assertSame(21000.0, $report['totals']['operating_expenses']); // 5.000 + 1*16.000
        $this->assertSame('complete', $report['meta']['data_completeness']);
        $this->assertContains('USD', $report['meta']['converted_currencies']);
        $this->assertSame([], $report['meta']['excluded_currencies']);
        $this->assertSame(16000.0, $report['meta']['fx_rates']['USD']);

        // Laporan tax_detail menampilkan pajak per event (termasuk konversi kurs).
        $taxReport = app(\App\Services\Saas\ReportCenterService::class)->companyReport(
            $tenant->fresh(), 'tax_detail',
            \Illuminate\Http\Request::create('/app/workspace/reports/tax_detail', 'GET', [
                'from' => now()->startOfMonth()->toDateString(), 'to' => $today, 'currency' => 'IDR',
            ])
        );
        $this->assertSame(2, count($taxReport['rows']));
        $this->assertEquals(27000.0, $taxReport['totals']['tax']); // 11.000 + 1 USD x 16.000
        $this->assertSame('tax_detail', $taxReport['key']);
    }

    public function test_consolidated_report_marks_missing_product_as_incomplete_not_zero(): void
    {
        $tenant = $this->makeTenant('toko_miss');
        app(ProductRegistryService::class)->ensureDefaults();
        // Product tenant kedua tanpa event (pos-resto) -> data sumber tidak lengkap.
        $resto = Product::where('slug', 'pos-resto')->firstOrFail();
        ProductTenant::create([
            'tenant_id' => $tenant->getKey(), 'product_id' => $resto->getKey(),
            'slug' => 'toko_miss-pos-resto', 'name' => 'Toko Miss — POS RestO',
            'database_name' => 'pt_missing_resto', 'status' => 'active', 'health_status' => 'unknown',
        ]);
        $service = app(EventBusService::class);
        $service->ingest('sale.completed', ['outlet_id' => '1', 'currency' => 'IDR', 'gross_sales' => 50000, 'cogs' => 30000, 'operating_expense' => 5000, 'cash_collected' => 50000, 'occurred_at' => now()->toDateString()], [
            'company_tenant_id' => $tenant->getKey(), 'product_id' => Product::where('slug', 'pos-retail')->value('id'),
        ]);
        $report = app(FinancialReportService::class)->consolidated($tenant->fresh(), now()->startOfMonth()->toDateString(), now()->toDateString(), 'IDR');
        $this->assertSame('partial', $report['meta']['data_completeness']);
        $this->assertNull($report['totals']['gross_sales']); // ada produk tanpa data -> total tidak diklaim
        $missing = collect($report['rows'])->firstWhere('product', 'POS RestO');
        $this->assertNotNull($missing);
        $this->assertNull($missing['gross_sales']);
        $this->assertContains('no_events', $missing['missing']);
    }

    public function test_company_webhook_delivery_signature_retry_dead_letter_and_replay(): void
    {
        $tenant = $this->makeTenant('toko_wh');
        app(ProductRegistryService::class)->ensureDefaults();
        $webhook = CompanyWebhook::create([
            'tenant_id' => $tenant->getKey(), 'url' => 'https://hook.test/events',
            'secret_enc' => Crypt::encryptString('secret-wh'), 'events' => ['sale.completed'], 'active' => true,
        ]);
        $shouldFail = false;
        Http::fake(function ($request) use (&$shouldFail) {
            return $shouldFail ? Http::response('error', 500) : Http::response('ok', 200);
        });
        $bus = app(EventBusService::class);
        $event = $bus->publish('sale.completed', ['outlet_id' => '1', 'gross_sales' => 1000], [
            'company_tenant_id' => $tenant->getKey(), 'product_id' => Product::where('slug', 'pos-retail')->value('id'),
        ]);
        $stats = $bus->processOutbox();
        $this->assertSame(1, $stats['delivered']);
        $this->assertSame('delivered', $event->fresh()->status);
        $this->assertSame('ok', $webhook->fresh()->last_status);
        Http::assertSent(function ($request) use ($event) {
            $sig = $request->header('X-Core-Signature')[0] ?? '';
            return $request->url() === 'https://hook.test/events'
                && ($request->header('X-Core-Event-Id')[0] ?? '') === $event->event_id
                && hash_equals(hash_hmac('sha256', $request->body(), 'secret-wh'), $sig);
        });

        // Gagal 3x -> dead_letter -> replay -> delivered.
        $shouldFail = true;
        $failedEvent = $bus->publish('sale.completed', ['outlet_id' => '1', 'gross_sales' => 2000], ['company_tenant_id' => $tenant->getKey()]);
        $bus->processOutbox($failedEvent->event_id);
        $this->assertSame('failed', $failedEvent->fresh()->status);
        for ($i = 0; $i < 2; $i++) {
            $failedEvent->refresh()->update(['available_at' => now()->subMinute()]);
            $bus->processOutbox($failedEvent->event_id);
        }
        $this->assertSame('dead_letter', $failedEvent->fresh()->status);
        $bus->replay($failedEvent->event_id);
        $this->assertSame('pending', $failedEvent->fresh()->status);
        $shouldFail = false;
        $bus->processOutbox($failedEvent->event_id);
        $this->assertSame('delivered', $failedEvent->fresh()->status);
    }

    public function test_company_workspace_webhook_and_api_key_management(): void
    {
        $tenant = $this->makeTenant('toko_int');
        app(ProductRegistryService::class)->ensureDefaults();
        $other = $this->makeTenant('toko_int2');
        $this->owner('toko_int', 'int@toko.test');
        $this->loginTenant('toko_int', 'int@toko.test');

        $this->post(route('workspace.webhooks.store'), [
            'url' => 'https://contoh.id/hook', 'events' => 'sale.completed,payment.received',
        ])->assertSessionHas('success');
        $webhook = CompanyWebhook::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->assertStringNotContainsString('secret', $webhook->secret_enc);
        $this->assertSame(['sale.completed', 'payment.received'], $webhook->events);

        $this->post(route('workspace.api-keys.store'), ['name' => 'ERP'])->assertSessionHas('success');
        $plain = session('api_key_plain');
        $this->assertStringStartsWith('sk_live_', $plain);
        $key = CompanyApiKey::where('tenant_id', $tenant->getKey())->firstOrFail();
        $this->assertSame(hash('sha256', $plain), $key->key_hash);
        $this->post(route('workspace.api-keys.revoke', $key->getKey()))->assertSessionHas('success');
        $this->assertNotNull($key->fresh()->revoked_at);

        // Cross-company: key/webhook tenant lain tidak boleh diubah.
        $foreign = CompanyApiKey::create([
            'tenant_id' => $other->getKey(), 'name' => 'Lain', 'key_prefix' => 'sk_live_x', 'key_hash' => hash('sha256', 'x'),
        ]);
        $this->post(route('workspace.api-keys.revoke', $foreign->getKey()))->assertNotFound();
        $this->assertNull($foreign->fresh()->revoked_at);
        $foreignWebhook = CompanyWebhook::create([
            'tenant_id' => $other->getKey(), 'url' => 'https://lain.id/hook',
            'secret_enc' => Crypt::encryptString('x'), 'active' => true,
        ]);
        $this->post(route('workspace.webhooks.toggle', $foreignWebhook->getKey()))->assertNotFound();
        $this->assertTrue($foreignWebhook->fresh()->active);
    }

    public function test_platform_and_company_report_center_exports(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_rep');
        app(ProductRegistryService::class)->ensureDefaults();
        $this->owner('toko_rep', 'rep@toko.test');
        $bus = app(EventBusService::class);
        $bus->ingest('sale.completed', ['outlet_id' => '1', 'currency' => 'IDR', 'gross_sales' => 123456, 'discounts' => 1000, 'cogs' => 50000, 'cash_collected' => 122456, 'occurred_at' => now()->toDateString()], [
            'company_tenant_id' => $tenant->getKey(), 'product_id' => Product::where('slug', 'pos-retail')->value('id'),
        ]);
        $bus->ingest('expense.recorded', ['outlet_id' => '1', 'currency' => 'IDR', 'amount' => 10000, 'occurred_at' => now()->toDateString()], [
            'company_tenant_id' => $tenant->getKey(), 'product_id' => Product::where('slug', 'pos-retail')->value('id'),
        ]);
        $tenant->update(['company_name' => '=HYPERLINK("http://evil")']);

        $this->actingAs($super, 'saas')->get('/saas/reports')->assertOk()->assertSee('Report Center', false);
        foreach (array_keys(\App\Services\Saas\ReportCenterService::PLATFORM_REPORTS) as $key) {
            $this->actingAs($super, 'saas')->get('/saas/reports/'.$key)->assertOk();
        }
        $this->actingAs($super, 'saas')->get('/saas/reports/companies?format=csv')->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $this->actingAs($super, 'saas')->get('/saas/reports/companies?format=csv')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv); // formula injection dilindungi
        $this->actingAs($super, 'saas')->get('/saas/reports/companies?format=xlsx')->assertOk();
        $pdf = $this->actingAs($super, 'saas')->get('/saas/reports/companies?format=pdf');
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->loginTenant('toko_rep', 'rep@toko.test');
        $this->get('/app/workspace/reports')->assertOk()->assertSee('Report Center', false);
        foreach (array_keys(\App\Services\Saas\ReportCenterService::COMPANY_REPORTS) as $key) {
            $this->get('/app/workspace/reports/'.$key.'?from='.now()->startOfMonth()->toDateString().'&to='.now()->toDateString())->assertOk();
        }
        $this->get('/app/workspace/reports/consolidated_profit_loss')->assertOk()
            ->assertSee('123.456,00', false)->assertSee('50000', false)->assertSee('10000', false)->assertSee('62456', false);
        $this->get('/app/workspace/reports/consolidated_sales?format=csv')->assertOk();
        $this->get('/app/workspace/reports/consolidated_sales?format=xlsx')->assertOk();
        $this->get('/app/workspace/reports/consolidated_sales?format=pdf')->assertOk();

        // Cross-company isolation: company B tidak melihat entry company A.
        $other = $this->makeTenant('toko_rep2');
        $reportB = app(FinancialReportService::class)->consolidated($other->fresh(), now()->startOfMonth()->toDateString(), now()->toDateString());
        $this->assertSame(0, $reportB['entries']);
        $this->assertSame('no_data', $reportB['meta']['data_completeness']);
    }

    public function test_payment_webhook_currency_and_replay_protection(): void
    {
        $tenant = $this->makeTenant('toko_pay');
        $sub = $tenant->activeSubscription;
        config(['saas.webhook_secret' => 'rahasia']);
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-PAY-1', 'amount' => 99000,
            'status' => 'pending', 'due_at' => now()->addDay(),
        ]);
        $payload = ['invoice_number' => 'INV-PAY-1', 'reference' => 'REF-PAY-1', 'amount' => 99000, 'currency' => 'USD', 'status' => 'paid'];
        $sig = hash_hmac('sha256', json_encode($payload), 'rahasia');
        $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => $sig])->assertStatus(422);
        $this->assertSame('pending', $invoice->fresh()->status);

        $payload['currency'] = 'IDR';
        $sig = hash_hmac('sha256', json_encode($payload), 'rahasia');
        $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => $sig])->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(1, \App\Models\Saas\PaymentWebhookEvent::count());
        // Replay callback identik -> duplicate, tidak menambah payment.
        $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => $sig])->assertOk()->assertJsonPath('duplicate', true);
        $this->assertSame(1, \App\Models\Saas\SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->count());
        $this->assertSame(1, \App\Models\Saas\PaymentWebhookEvent::count());
    }
}
