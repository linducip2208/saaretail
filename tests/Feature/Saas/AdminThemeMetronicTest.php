<?php

namespace Tests\Feature\Saas;

class AdminThemeMetronicTest extends SaasTestCase
{
    public function test_saas_login_uses_metronic_auth_shell(): void
    {
        $this->get('/saas/masuk')->assertOk()
            ->assertSee('metronic/css/styles.css', false)
            ->assertSee('metronic/css/saas-bridge.css', false)
            ->assertSee('saas-auth-card', false)
            ->assertSee('SAAS CORE', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_saas_dashboard_uses_metronic_sidebar_header_and_scripts(): void
    {
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->get(route('saas.dashboard'))->assertOk()
            ->assertSee('id="saasSidebar"', false)
            ->assertSee('kt-sidebar', false)
            ->assertSee('id="sidebarToggle"', false)
            ->assertSee('id="sidebarBackdrop"', false)
            ->assertSee('metronic/js/ktui.min.js', false)
            ->assertSee('metronic/js/saas-admin.js', false)
            ->assertSee('Dashboard SaaS', false)
            ->assertSee('Kesehatan server DB (TCP)', false)
            ->assertSee('Monitoring sistem', false);

        $this->actingAs($super, 'saas')->get(route('saas.tenants'))->assertOk()
            ->assertSee('id="saasSidebar"', false)
            ->assertSee('Tenant');

        $this->actingAs($super, 'saas')->get(route('saas.products'))->assertOk()
            ->assertSee('Product Management &amp; Application Audit', false);

        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Landing Page Builder');
    }
}
