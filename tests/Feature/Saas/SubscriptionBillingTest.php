<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;

class SubscriptionBillingTest extends SaasTestCase
{
    public function test_trial_subscription_is_active(): void
    {
        $tenant = $this->makeTenant('toko_trial');
        $ent = app(\App\Services\Saas\EntitlementService::class);
        $this->assertTrue($ent->subscriptionActive($tenant->fresh()));
        $this->assertEquals(1, $ent->limit($tenant->fresh(), 'max_outlets'));
    }

    public function test_expired_trial_is_inactive(): void
    {
        $tenant = $this->makeTenant('toko_exp');
        $sub = $tenant->activeSubscription;
        $sub->update(['trial_ends_at' => now()->subDay()]);
        $ent = app(\App\Services\Saas\EntitlementService::class);
        $this->assertFalse($ent->subscriptionActive($tenant->fresh()));
    }

    public function test_outlet_limit_enforced(): void
    {
        $tenant = $this->makeTenant('toko_lim');
        $ent = app(\App\Services\Saas\EntitlementService::class);
        // Plan starter: max_outlets=1; tenant seed membuat 1 outlet PUSAT.
        $t = $tenant->fresh();
        $this->assertFalse($ent->canAddOutlet($t, 1));
        $this->assertTrue($ent->canAddOutlet($t, 0));
        $this->assertFalse($ent->canAddUser($t, 2));
        $this->assertTrue($ent->canAddUser($t, 1));
    }

    public function test_suspend_and_reactivate_via_panel(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_sus');

        $this->actingAs($super, 'saas')->post(route('saas.tenants.suspend', $tenant->getKey()), ['reason' => 'uji'])
            ->assertSessionHas('success');
        $this->assertEquals('suspended', $tenant->fresh()->status);
        // Data tidak dihapus.
        $this->assertNotNull(Tenant::find($tenant->getKey()));

        $this->actingAs($super, 'saas')->post(route('saas.tenants.reactivate', $tenant->getKey()))
            ->assertSessionHas('success');
        $this->assertEquals('active', $tenant->fresh()->status);
    }

    public function test_customer_cannot_suspend(): void
    {
        $tenant = $this->makeTenant('toko_cus');
        $role = \App\Models\Saas\SaasRole::where('slug', 'customer')->first();
        $cust = \App\Models\Saas\SaasUser::create([
            'name' => 'Cust', 'email' => 'cust@test.local', 'password' => bcrypt('secret123'),
            'saas_role_id' => $role->getKey(), 'active' => true,
        ]);
        $tenant->update(['owner_saas_user_id' => $cust->getKey()]);
        $this->actingAs($cust, 'saas')->post(route('saas.tenants.suspend', $tenant->getKey()))
            ->assertForbidden();
    }

    public function test_manual_invoice_and_verify(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_inv');
        $sub = $tenant->activeSubscription;

        $this->actingAs($super, 'saas')->post(route('saas.billing.invoice'), [
            'subscription_id' => $sub->getKey(), 'amount' => 99000, 'due_days' => 7,
        ])->assertSessionHas('success');

        $invoice = SubscriptionInvoice::where('subscription_id', $sub->getKey())->firstOrFail();
        $payment = $invoice->payments()->firstOrFail();
        $this->actingAs($super, 'saas')->post(route('saas.billing.verify', $payment->getKey()))
            ->assertSessionHas('success');
        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('verified', $payment->fresh()->status);
        $this->assertEquals('active', Subscription::find($sub->getKey())->status);
    }

    public function test_midtrans_webhook_signature_verified(): void
    {
        $tenant = $this->makeTenant('toko_md');
        $sub = $tenant->activeSubscription;
        config(['saas.midtrans_server_key' => 'MidtransUji123']);
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-MD-001',
            'amount' => 99000, 'status' => 'pending', 'due_at' => now()->addDays(7),
        ]);
        $sig = hash('sha512', 'INV-MD-001' . '200' . '99000' . 'MidtransUji123');

        // Tanpa server key → 401.
        config(['saas.midtrans_server_key' => '']);
        $this->postJson('/api/v1/webhooks/saas/midtrans', [
            'order_id' => 'INV-MD-001', 'status_code' => '200', 'gross_amount' => '99000',
            'signature_key' => $sig, 'transaction_status' => 'settlement',
        ])->assertStatus(401);
        config(['saas.midtrans_server_key' => 'MidtransUji123']);

        // Signature salah → 401.
        $this->postJson('/api/v1/webhooks/saas/midtrans', [
            'order_id' => 'INV-MD-001', 'status_code' => '200', 'gross_amount' => '99000',
            'signature_key' => str_repeat('0', 128), 'transaction_status' => 'settlement',
        ])->assertStatus(401);

        // Signature benar → lunas.
        $this->postJson('/api/v1/webhooks/saas/midtrans', [
            'order_id' => 'INV-MD-001', 'status_code' => '200', 'gross_amount' => '99000',
            'signature_key' => $sig, 'transaction_status' => 'settlement',
        ])->assertOk();
        $this->assertEquals('paid', $invoice->fresh()->status);

        // Status deny → tercatat failed, invoice tetap menunggu.
        $invoice2 = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-MD-002',
            'amount' => 99000, 'status' => 'pending', 'due_at' => now()->addDays(7),
        ]);
        $sig2 = hash('sha512', 'INV-MD-002' . '202' . '99000' . 'MidtransUji123');
        $this->postJson('/api/v1/webhooks/saas/midtrans', [
            'order_id' => 'INV-MD-002', 'status_code' => '202', 'gross_amount' => '99000',
            'signature_key' => $sig2, 'transaction_status' => 'deny',
        ])->assertOk();
        $this->assertEquals('pending', $invoice2->fresh()->status);
        $this->assertEquals('failed', $invoice2->payments()->first()->status);
    }

    public function test_webhook_hmac_verified_and_rejects_bad_signature(): void
    {
        $tenant = $this->makeTenant('toko_wh');
        $sub = $tenant->activeSubscription;
        config(['saas.webhook_secret' => 'ujirahasia']);
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-TEST-001',
            'amount' => 99000, 'status' => 'pending', 'due_at' => now()->addDays(7),
        ]);
        $payload = ['invoice_number' => 'INV-TEST-001', 'reference' => 'REF-1', 'amount' => 99000, 'status' => 'paid'];

        $bad = $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => 'salah']);
        $bad->assertStatus(401);

        $sig = hash_hmac('sha256', json_encode($payload), 'ujirahasia');
        $ok = $this->postJson('/api/v1/webhooks/saas/manual', $payload, ['X-Saas-Signature' => $sig]);
        $ok->assertOk();
        $this->assertEquals('paid', $invoice->fresh()->status);
    }
}
