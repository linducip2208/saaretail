<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasLead;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;

class LandingFormBuilderTest extends SaasTestCase
{
    public function test_admin_builds_contact_fields_and_public_form_validates_and_stores_answers(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->get(route('saas.cms.landing'))->assertOk()
            ->assertSee('Form Builder Kontak', false)
            ->assertSee('Tambah Field', false)
            ->assertSee(route('saas.cms.landing.contact-form.update'), false);

        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.contact-form.update'), [
            'fields' => [
                ['key' => 'segment', 'label' => 'Segmen bisnis', 'type' => 'select', 'required' => 1, 'active' => 1, 'placeholder' => '', 'options' => "retail\nresto\nlaundry"],
                ['key' => 'branch_count', 'label' => 'Jumlah cabang', 'type' => 'text', 'required' => 0, 'active' => 1, 'placeholder' => 'contoh: 3', 'options' => ''],
                ['key' => 'hidden_field', 'label' => 'Field Tersembunyi', 'type' => 'text', 'required' => 0, 'active' => 0, 'placeholder' => '', 'options' => ''],
                ['key' => 'email', 'label' => 'Email instansi', 'type' => 'email', 'required' => 0, 'active' => 1, 'placeholder' => '', 'options' => ''],
            ],
        ])->assertRedirect(route('saas.cms.landing'))->assertSessionHas('success');

        $stored = json_decode((string) SaasCmsSetting::where('key', 'landing_contact_fields')->value('value'), true);
        $this->assertCount(4, $stored);
        $keys = array_column($stored, 'key');
        $this->assertContains('segment', $keys);
        $this->assertContains('branch_count', $keys);
        $this->assertContains('custom_email', $keys); // key reserved dinormalisasi
        $this->assertContains('hidden_field', $keys);
        $this->assertSame(['retail', 'resto', 'laundry'], $stored[0]['options']);
        $this->assertTrue($stored[0]['required']);
        $this->assertFalse($stored[2]['active']);
        $this->assertTrue(SaasAuditLog::where('action', 'cms.landing_form_updated')->exists());

        // Landing menampilkan field custom aktif + atribut required + opsi.
        auth('saas')->logout();
        $html = $this->get('/kontak')->assertOk()->getContent();
        $this->assertStringContainsString('Segmen bisnis', $html);
        $this->assertStringContainsString('name="segment"', $html);
        $this->assertStringContainsString('<option value="resto"', $html);
        $this->assertStringContainsString('Jumlah cabang', $html);
        $this->assertStringContainsString('placeholder="contoh: 3"', $html);
        $this->assertStringNotContainsString('Field Tersembunyi', $html);
        $this->assertStringContainsString('name="custom_email"', $html);

        // Field wajib kosong ditolak; lead tidak tersimpan.
        $this->post('/kontak', [
            'name' => 'Rina', 'email' => 'rina.form@contoh.id', 'message' => 'Butuh demo',
        ])->assertSessionHasErrors('segment');
        $this->assertSame(0, SaasLead::count());

        // Opsi di luar daftar ditolak.
        $this->post('/kontak', [
            'name' => 'Rina', 'email' => 'rina.form@contoh.id', 'segment' => 'tidak-ada',
        ])->assertSessionHasErrors('segment');

        // Isian valid tersimpan ke lead sebagai ringkasan terstruktur.
        $this->post('/kontak', [
            'name' => 'Rina', 'email' => 'RINA.FORM@contoh.id', 'company' => 'PT Form',
            'message' => 'Butuh demo', 'segment' => 'resto', 'branch_count' => '5', 'custom_email' => 'ops@form.id',
        ])->assertRedirect(route('saas.page', ['slug' => 'kontak']))->assertSessionHas('success');
        $lead = SaasLead::where('email', 'rina.form@contoh.id')->firstOrFail();
        $this->assertStringContainsString('Butuh demo', (string) $lead->message);
        $this->assertStringContainsString('Data form:', (string) $lead->message);
        $this->assertStringContainsString('Segmen bisnis: resto', (string) $lead->message);
        $this->assertStringContainsString('Jumlah cabang: 5', (string) $lead->message);
        $this->assertStringContainsString('Email instansi: ops@form.id', (string) $lead->message);
        $this->assertSame('website-kontak', $lead->source);

        // Template bold/minimal juga merender field kustom.
        SaasCmsSetting::updateOrCreate(['key' => 'landing_template'], ['value' => 'bold']);
        $this->get('/kontak')->assertOk()->assertSee('name="segment"', false)->assertSee('name="branch_count"', false);
    }

    public function test_form_builder_validation_reset_and_rbac(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.contact-form.update'), [
            'fields' => [['label' => '', 'type' => 'text']],
        ])->assertSessionHas('success');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_contact_fields')->exists());

        // Reset landing menghapus field kustom.
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.contact-form.update'), [
            'fields' => [['key' => 'budget', 'label' => 'Anggaran', 'type' => 'text', 'required' => 0, 'active' => 1, 'placeholder' => '', 'options' => '']],
        ])->assertSessionHas('success');
        auth('saas')->logout();
        $this->get('/kontak')->assertOk()->assertSee('Anggaran', false);
        $this->actingAs($super, 'saas')->post(route('saas.cms.landing.reset'))->assertSessionHas('success');
        $this->assertFalse(SaasCmsSetting::where('key', 'landing_contact_fields')->exists());
        auth('saas')->logout();
        $this->get('/kontak')->assertOk()->assertDontSee('Anggaran', false);

        // Viewer tidak dapat mengubah form.
        $viewerRole = SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = SaasUser::create([
            'name' => 'Viewer', 'email' => 'form.viewer@test.local', 'password' => 'password123',
            'saas_role_id' => $viewerRole->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->post(route('saas.cms.landing.contact-form.update'), ['fields' => []])
            ->assertForbidden();
    }
}
