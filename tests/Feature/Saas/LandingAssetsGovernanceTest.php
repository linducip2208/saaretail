<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;

class LandingAssetsGovernanceTest extends SaasTestCase
{
    public function test_custom_css_js_governance_sanitization_render_toggle_and_separate_permission(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Custom CSS &amp; Scripts (Governance)', false)
            ->assertSee('name="landing_custom_css"', false)
            ->assertSee('name="landing_custom_js"', false)
            ->assertSee('name="landing_custom_js_enabled"', false);

        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.assets.update'), [
            'landing_custom_css' => "@import url('https://evil.test/x.css');\n.hero{background:red;behavior:url(x.htc);width:expression(alert(1));}</style><script>alert(1)</script>",
            'landing_custom_js' => "console.log('landing-ok');</script><script>alert(2)</script>",
            'landing_custom_js_enabled' => 1,
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');

        $stored = SaasCmsSetting::whereIn('key', ['landing_custom_css', 'landing_custom_js', 'landing_custom_js_enabled'])
            ->pluck('value', 'key')->all();
        $this->assertStringNotContainsString('@import', $stored['landing_custom_css']);
        $this->assertStringNotContainsString('expression', $stored['landing_custom_css']);
        $this->assertStringNotContainsString('behavior', $stored['landing_custom_css']);
        $this->assertStringNotContainsString('</style', $stored['landing_custom_css']);
        $this->assertStringNotContainsString('<script', $stored['landing_custom_css']);
        $this->assertStringContainsString('.hero{background:red', $stored['landing_custom_css']);
        $this->assertStringNotContainsString('</script', $stored['landing_custom_js']);
        $this->assertStringNotContainsString('<script', $stored['landing_custom_js']);
        $this->assertStringContainsString("console.log('landing-ok')", $stored['landing_custom_js']);
        $this->assertSame('1', $stored['landing_custom_js_enabled']);
        $this->assertTrue(SaasAuditLog::where('action', 'cms.landing_assets_updated')->exists());

        // Render di landing (semua template) saat enabled.
        foreach (['mockup', 'bold'] as $template) {
            SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => $template]);
            auth('saas')->logout();
            $this->get('/')->assertOk()
                ->assertSee('<style id="landing-custom-css">', false)
                ->assertSee('.hero{background:red', false)
                ->assertSee('id="landing-custom-js"', false)
                ->assertSee('landing-ok', false)
                ->assertSee("console.log('landing-ok')", false)
                ->assertDontSee('</style><script', false)
                ->assertDontSee('<script>alert(2)', false);
        }
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'mockup']);

        // Nonaktifkan JS: CSS tetap render, script tidak dirender.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.assets.update'), [
            'landing_custom_css' => '.hero{color:#111}',
            'landing_custom_js' => "console.log('should-not-render');",
            'landing_custom_js_enabled' => 0,
        ])->assertSessionHas('success');
        $this->assertSame('0', SaasCmsSetting::where('key', 'landing_custom_js_enabled')->value('value'));
        auth('saas')->logout();
        $this->get('/')->assertOk()
            ->assertSee('<style id="landing-custom-css">', false)
            ->assertSee('.hero{color:#111}', false)
            ->assertDontSee('id="landing-custom-js"', false)
            ->assertDontSee('should-not-render', false);

        // Reset landing menghapus custom CSS/JS/enabled.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.reset'))->assertSessionHas('success');
        $this->assertFalse(SaasCmsSetting::whereIn('key', ['landing_custom_css', 'landing_custom_js', 'landing_custom_js_enabled'])->exists());
        auth('saas')->logout();
        $this->get('/')->assertOk()->assertDontSee('landing-custom-css', false)->assertDontSee('landing-custom-js', false);

        // Role dengan cms.manage saja (administrator) tidak boleh mengubah aset.
        $adminRole = SaasRole::where('slug', 'administrator')->firstOrFail();
        $admin = SaasUser::create([
            'name' => 'Admin CMS', 'email' => 'assets.admin@test.local', 'password' => 'password123',
            'saas_role_id' => $adminRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($admin, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Butuh izin terpisah', false)
            ->assertDontSee('name="landing_custom_css"', false);
        $this->actingAs($admin, 'saas')->post(route('saas.cms.landing.assets.update'), [
            'landing_custom_css' => '.hack{}', 'landing_custom_js_enabled' => 0,
        ])->assertForbidden();

        // Role webmaster (cms.manage + cms.assets) boleh.
        $webmasterRole = SaasRole::where('slug', 'webmaster')->firstOrFail();
        $webmaster = SaasUser::create([
            'name' => 'Webmaster', 'email' => 'assets.webmaster@test.local', 'password' => 'password123',
            'saas_role_id' => $webmasterRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($webmaster, 'saas')->post(route('saas.cms.landing.assets.update'), [
            'landing_custom_css' => '.webmaster{display:block}', 'landing_custom_js' => '', 'landing_custom_js_enabled' => 0,
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');
        $this->assertSame('.webmaster{display:block}', SaasCmsSetting::where('key', 'landing_custom_css')->value('value'));
    }

    public function test_security_headers_on_public_admin_and_api_responses(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $this->get('/saas/masuk')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $this->postJson('/api/v1/login', ['email' => 'tidak-ada@test.local', 'password' => 'salah'])
            ->assertStatus(422)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
