<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;

class LandingCustomSectionsTest extends SaasTestCase
{
    public function test_admin_can_crud_duplicate_reorder_and_sanitize_custom_landing_sections(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Section Kustom Bebas', false)
            ->assertSee('Tambah Section', false)
            ->assertSee('Simpan Section Kustom', false)
            ->assertSee('name="sections[', false);

        // Tambah 3 blok (2 aktif, 1 nonaktif) + 1 baris kosong diabaikan.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.sections.update'), [
            'sections' => [
                [
                    'id' => 'sec-alpha-001', 'title' => 'Alpha Section',
                    'body' => '<p>Isi <strong>Alpha</strong></p><script>alert(1)</script><a href="javascript:alert(2)" onclick="x()">Link</a>',
                    'style' => 'dark', 'align' => 'center', 'active' => 1,
                ],
                [
                    'id' => 'sec-beta-0002', 'title' => 'Beta Section',
                    'body' => '<p>Isi Beta <a href="/fitur">Fitur</a></p>',
                    'style' => 'tint', 'align' => 'left', 'active' => 1,
                ],
                [
                    'id' => 'sec-hidden-003', 'title' => 'Hidden Section',
                    'body' => '<p>Tidak tampil</p>', 'style' => 'light', 'align' => 'left', 'active' => 0,
                ],
                ['title' => '', 'body' => '', 'style' => 'light', 'align' => 'left', 'active' => 1],
            ],
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');

        $raw = (string) SaasCmsSetting::where('key', 'landing_custom_sections')->value('value');
        $this->assertNotSame('', $raw);
        $this->assertStringNotContainsString('<script', $raw);
        $this->assertStringNotContainsString('onclick', $raw);
        $this->assertStringNotContainsString('javascript:', $raw);
        $decoded = json_decode($raw, true);
        $this->assertCount(3, $decoded);
        $this->assertSame('sec-alpha-001', $decoded[0]['id']);
        $this->assertTrue($decoded[0]['active']);
        $this->assertFalse($decoded[2]['active']);
        $this->assertTrue(SaasAuditLog::where('action', 'cms.landing_sections_updated')->exists());

        // Landing mockup: hanya blok aktif, urutan sesuai, HTML tersanitasi.
        auth('saas')->logout();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Alpha Section', $html);
        $this->assertStringContainsString('Beta Section', $html);
        $this->assertStringNotContainsString('Hidden Section', $html);
        $this->assertStringContainsString('custom-block style-dark align-center', $html);
        $this->assertStringContainsString('custom-block style-tint align-left', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('onclick="x()"', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $posAlpha = strpos($html, 'Alpha Section');
        $posBeta = strpos($html, 'Beta Section');
        $posCta = strpos($html, '<div class="cta-band">');
        $this->assertNotFalse($posAlpha);
        $this->assertNotFalse($posBeta);
        $this->assertNotFalse($posCta);
        $this->assertLessThan($posBeta, $posAlpha, 'Urutan Alpha lalu Beta harus dipertahankan');
        $this->assertLessThan($posCta, $posBeta, 'Section kustom tampil sebelum CTA akhir');

        // Template bold & minimal sama-sama merender blok kustom.
        foreach (['bold', 'minimal'] as $template) {
            SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => $template]);
            $this->get('/')->assertOk()
                ->assertSee('data-template="'.$template.'"', false)
                ->assertSee('Alpha Section', false)
                ->assertSee('Beta Section', false)
                ->assertDontSee('Hidden Section', false);
        }
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'mockup']);

        // Duplikat + reorder: Beta (dengan salinan) di depan, Alpha dinonaktifkan.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.sections.update'), [
            'sections' => [
                ['id' => 'sec-beta-0002', 'title' => 'Beta Section', 'body' => '<p>Isi Beta</p>', 'style' => 'tint', 'align' => 'left', 'active' => 1],
                ['id' => '', 'title' => 'Beta Salinan', 'body' => '<p>Duplikat Beta</p>', 'style' => 'light', 'align' => 'center', 'active' => 1],
                ['id' => 'sec-alpha-001', 'title' => 'Alpha Section', 'body' => '<p>Isi Alpha</p>', 'style' => 'dark', 'align' => 'center', 'active' => 0],
            ],
        ])->assertSessionHas('success');

        auth('saas')->logout();
        $html2 = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('Alpha Section', $html2);
        $this->assertStringContainsString('Beta Section', $html2);
        $this->assertStringContainsString('Beta Salinan', $html2);
        $this->assertLessThan(strpos($html2, 'Beta Salinan'), strpos($html2, 'Beta Section'));
        $stored2 = json_decode((string) SaasCmsSetting::where('key', 'landing_custom_sections')->value('value'), true);
        $this->assertNotEmpty($stored2[1]['id']);
        $this->assertNotSame($stored2[0]['id'], $stored2[1]['id']);

        // Editor menampilkan baris tersimpan.
        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Beta Salinan', false)
            ->assertSee('sec-beta-0002', false);

        // Hapus semua blok -> setting dihapus, landing tidak punya section kustom.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.sections.update'), ['sections' => []])
            ->assertSessionHas('success');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_custom_sections')->exists());
        auth('saas')->logout();
        $this->get('/')->assertOk()->assertDontSee('id="section-kustom"', false);

        // Reset landing juga menghapus custom sections.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.sections.update'), [
            'sections' => [
                ['id' => 'sec-reset-01', 'title' => 'Reset Section', 'body' => '<p>Hapus saat reset</p>', 'style' => 'light', 'align' => 'left', 'active' => 1],
            ],
        ])->assertSessionHas('success');
        auth('saas')->logout();
        $this->get('/')->assertOk()->assertSee('Reset Section', false);
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.reset'))->assertSessionHas('success');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_custom_sections')->exists());
        auth('saas')->logout();
        $this->get('/')->assertOk()->assertDontSee('Reset Section', false);
    }

    public function test_custom_sections_validation_and_permission(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.sections.update'), [
            'sections' => [
                ['title' => 'Invalid Style', 'body' => '<p>x</p>', 'style' => 'neon', 'align' => 'left', 'active' => 1],
            ],
        ])->assertSessionHasErrors('sections.0.style');

        $tooMany = [];
        for ($i = 0; $i < 31; $i++) {
            $tooMany[] = ['title' => 'Blok '.$i, 'body' => '<p>Isi</p>', 'style' => 'light', 'align' => 'left', 'active' => 1];
        }
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.sections.update'), ['sections' => $tooMany])
            ->assertSessionHasErrors('sections');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_custom_sections')->exists());

        $viewerRole = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'section.viewer@test.local', 'password' => 'password123',
            'saas_role_id' => $viewerRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->post(route('saas.cms.landing.sections.update'), ['sections' => []])
            ->assertForbidden();
    }
}
