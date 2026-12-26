<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\TenantMembership;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class OidcSsoTest extends SaasTestCase
{
    private function configureOidc(array $overrides = []): void
    {
        config(array_merge([
            'saas.oidc.enabled' => true,
            'saas.oidc.client_id' => 'client-123',
            'saas.oidc.client_secret' => 'secret-xyz',
            'saas.oidc.redirect_uri' => 'http://pos-retail.test/auth/oidc/callback',
            'saas.oidc.authorize_endpoint' => 'https://idp.test/authorize',
            'saas.oidc.token_endpoint' => 'https://idp.test/token',
            'saas.oidc.userinfo_endpoint' => 'https://idp.test/userinfo',
            'saas.oidc.auto_provision' => false,
        ], $overrides));
    }

    private function fakeIdp(string $email = 'sso@test.local', string $name = 'SSO User'): void
    {
        Http::fake([
            'idp.test/token' => Http::response(['access_token' => 'tok-123', 'token_type' => 'Bearer', 'id_token' => 'h.eyJzdWIiOiJ1MSJ9.sig'], 200),
            'idp.test/userinfo' => Http::response(['sub' => 'u1', 'email' => $email, 'name' => $name], 200),
        ]);
    }

    public function test_oidc_redirect_builds_authorization_url_and_callback_logs_in_existing_user(): void
    {
        $this->configureOidc();
        $tenant = $this->makeTenant('toko_sso');
        $user = GlobalUser::firstOrCreate(
            ['email' => 'sso@test.local'],
            ['name' => 'SSO User', 'password' => 'password', 'email_verified_at' => now(), 'active' => true]
        );
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $user->getKey()],
            ['role' => 'owner', 'active' => true, 'accepted_at' => now()]
        );
        $this->fakeIdp();

        $res = $this->get('/auth/oidc');
        $res->assertRedirect();
        $location = (string) $res->headers->get('Location');
        $this->assertStringStartsWith('https://idp.test/authorize?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $q);
        $this->assertSame('code', $q['response_type']);
        $this->assertSame('client-123', $q['client_id']);
        $this->assertSame('http://pos-retail.test/auth/oidc/callback', $q['redirect_uri']);
        $this->assertNotEmpty($q['state']);
        $this->assertNotEmpty($q['nonce']);

        $callback = $this->get('/auth/oidc/callback?code=abc123&state='.urlencode($q['state']));
        $callback->assertRedirect(route('tenant.continue'));
        $this->assertTrue(Auth::guard('central')->check());
        $this->assertSame('sso@test.local', Auth::guard('central')->user()->email);
        Http::assertSent(fn ($request) => $request->url() === 'https://idp.test/token'
            && $request['grant_type'] === 'authorization_code'
            && $request['code'] === 'abc123'
            && $request['client_secret'] === 'secret-xyz');
    }

    public function test_oidc_rejects_invalid_state_and_unregistered_email_without_auto_provision(): void
    {
        $this->configureOidc();
        $this->fakeIdp();
        // state salah / kosong -> kembali ke login dengan error.
        $this->get('/auth/oidc');
        $res = $this->get('/auth/oidc/callback?code=abc&state=salah');
        $res->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertFalse(Auth::guard('central')->check());

        // auto_provision=false & email tidak terdaftar -> ditolak.
        $res2 = $this->get('/auth/oidc');
        parse_str((string) parse_url((string) $res2->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->get('/auth/oidc/callback?code=abc&state='.urlencode($q['state']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('global_users', ['email' => 'sso@test.local'], 'central');

        // auto_provision=true -> user dibuat & login.
        $this->configureOidc(['saas.oidc.auto_provision' => true]);
        $res3 = $this->get('/auth/oidc');
        parse_str((string) parse_url((string) $res3->headers->get('Location'), PHP_URL_QUERY), $q3);
        $this->get('/auth/oidc/callback?code=abc&state='.urlencode($q3['state']))
            ->assertRedirect(route('tenant.continue'));
        $this->assertDatabaseHas('global_users', ['email' => 'sso@test.local', 'active' => true], 'central');
        $this->assertTrue(Auth::guard('central')->check());
    }

    public function test_oidc_disabled_returns_404_and_login_shows_button_only_when_enabled(): void
    {
        config(['saas.oidc.enabled' => false]);
        $this->get('/auth/oidc')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Masuk dengan SSO', false);

        $this->configureOidc();
        $this->get('/login')->assertOk()->assertSee('Masuk dengan SSO (OIDC)', false);
    }
}
