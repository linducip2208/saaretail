<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;

class LandingSectionLayoutTest extends SaasTestCase
{
    public function test_admin_reorders_and_hides_builtin_sections_and_landing_renders_layout(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Urutan &amp; Visibilitas Section Bawaan', false)
            ->assertSee('name="layout[0][key]"', false)
            ->assertSee('Simpan Urutan Section', false);

        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.section-layout.update'), [
            'layout' => [
                ['key' => 'pricing', 'visible' => 1],
                ['key' => 'hero', 'visible' => 1],
                ['key' => 'products', 'visible' => 0],
                ['key' => 'architecture', 'visible' => 0],
            ],
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');

        $stored = json_decode((string) SaasCmsSetting::where('key', 'landing_section_layout')->value('value'), true);
        $this->assertSame('pricing', $stored[0]['key']);
        $this->assertTrue($stored[0]['visible']);
        $this->assertSame('hero', $stored[1]['key']);
        $this->assertSame('products', $stored[2]['key']);
        $this->assertFalse($stored[2]['visible']);
        $this->assertSame('architecture', $stored[3]['key']);
        $this->assertFalse($stored[3]['visible']);
        // Section lain yang tidak dikirim tetap ditambahkan (default visible).
        $keys = array_column($stored, 'key');
        $this->assertContains('cta', $keys);
        $this->assertContains('custom', $keys);
        $this->assertTrue(SaasAuditLog::where('action', 'cms.landing_section_layout_updated')->exists());

        // Landing memuat atribut section + skrip layout urut/visibilitas.
        auth('saas')->logout();
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['hero', 'products', 'architecture', 'pricing', 'addons', 'cta'] as $section) {
            $this->assertStringContainsString('data-landing-section="'.$section.'"', $html);
        }
        $this->assertStringContainsString('id="landing-section-layout-script"', $html);
        $this->assertMatchesRegularExpression('/<script[^>]*nonce="[^"]+"[^>]*id="landing-section-layout-script"/', $html);
        $this->assertStringContainsString('"key":"pricing"', $html);
        $this->assertStringContainsString('"key":"products","label":"Ekosistem Produk","visible":false', $html);

        // Template bold/minimal memakai layout yang sama.
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'bold']);
        $this->get('/')->assertOk()
            ->assertSee('data-template="bold"', false)
            ->assertSee('data-landing-section="pricing"', false)
            ->assertSee('"key":"pricing"', false);
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'mockup']);

        // Simpan urutan berbeda -> urutan di setting berubah.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.section-layout.update'), [
            'layout' => [
                ['key' => 'cta', 'visible' => 1],
                ['key' => 'pricing', 'visible' => 1],
                ['key' => 'faq', 'visible' => 1],
            ],
        ])->assertSessionHas('success');
        $stored = json_decode((string) SaasCmsSetting::where('key', 'landing_section_layout')->value('value'), true);
        $this->assertSame(['cta', 'pricing', 'faq'], array_slice(array_column($stored, 'key'), 0, 3));

        // Reset landing menghapus pengaturan layout.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.reset'))->assertSessionHas('success');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_section_layout')->exists());
    }

    public function test_section_layout_validation_and_rbac(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.section-layout.update'), [
            'layout' => [['key' => 'tidak-ada', 'visible' => 1]],
        ])->assertSessionHasErrors('layout.0.key');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_section_layout')->exists());

        $viewerRole = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'layout.viewer@test.local', 'password' => 'password123',
            'saas_role_id' => $viewerRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->post(route('saas.cms.landing.section-layout.update'), [
            'layout' => [['key' => 'hero', 'visible' => 1]],
        ])->assertForbidden();
    }
}
