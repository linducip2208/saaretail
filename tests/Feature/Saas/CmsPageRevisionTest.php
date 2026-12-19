<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasCmsPageRevision;

class CmsPageRevisionTest extends SaasTestCase
{
    public function test_page_save_creates_sanitized_revision_preview_and_restore(): void
    {
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.store'), [
            'title' => 'Tentang Versi 1', 'slug' => 'tentang-revisi', 'template' => 'landing',
            'content' => '<p>Versi satu</p><script>alert(1)</script>', 'status' => 'draft',
            'meta_title' => 'Meta 1', 'meta_description' => 'Desc 1', 'sort_order' => 2,
        ])->assertSessionHas('success');
        $page = SaasCmsPage::where('slug', 'tentang-revisi')->firstOrFail();
        $this->assertSame(1, $page->revisions()->count());
        $rev1 = $page->revisions()->firstOrFail();
        $this->assertStringNotContainsString('<script', (string) $rev1->content);
        $this->assertStringContainsString('Versi satu', (string) $rev1->content);
        $this->assertSame($super->getKey(), (int) $rev1->changed_by_saas_user_id);

        // Pratinjau draft hanya untuk admin CMS; publik tidak melihat, header noindex.
        $this->actingAs($super, 'saas')->get(route('saas.cms.pages.preview', $page->getKey()))
            ->assertOk()->assertSee('Versi satu', false)->assertSee('draft', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        auth('saas')->logout();
        $this->get(route('saas.cms.pages.preview', $page->getKey()))->assertRedirect('/saas/masuk');

        // Update -> revisi kedua tersimpan, bukan menimpa riwayat.
        $this->actingAs($super, 'saas')->patch(route('saas.cms.pages.update', $page->getKey()), [
            'title' => 'Tentang Versi 2', 'template' => 'landing', 'content' => '<p>Versi dua</p>',
            'status' => 'published', 'meta_title' => 'Meta 2', 'meta_description' => 'Desc 2', 'sort_order' => 3,
        ])->assertSessionHas('success');
        $page->refresh();
        $this->assertSame('Tentang Versi 2', $page->title);
        $this->assertSame(2, $page->revisions()->count());

        // Restore revisi 1: isi kembali ke versi 1, status publikasi tidak berubah diam-diam,
        // dan restore menghasilkan revisi baru (riwayat tetap utuh).
        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.revisions.restore', [$page->getKey(), $rev1->getKey()]))
            ->assertSessionHas('success');
        $page->refresh();
        $this->assertSame('Tentang Versi 1', $page->title);
        $this->assertStringContainsString('Versi satu', (string) $page->content);
        $this->assertSame('Meta 1', $page->meta_title);
        $this->assertSame('published', $page->status);
        $this->assertSame(3, $page->revisions()->count());
        $this->assertTrue(SaasAuditLog::where('action', 'cms.page_revision_restored')->exists());
    }

    public function test_revision_cross_page_restore_rejected_and_delete_cleans_revisions(): void
    {
        $super = $this->makeSuperadmin();
        foreach (['halaman-a' => 'A', 'halaman-b' => 'B'] as $slug => $title) {
            $this->actingAs($super, 'saas')->post(route('saas.cms.pages.store'), [
                'title' => $title, 'slug' => $slug, 'content' => '<p>Isi '.$title.'</p>', 'status' => 'draft',
            ])->assertSessionHas('success');
        }
        $a = SaasCmsPage::where('slug', 'halaman-a')->firstOrFail();
        $b = SaasCmsPage::where('slug', 'halaman-b')->firstOrFail();
        $revA = SaasCmsPageRevision::where('page_id', $a->getKey())->firstOrFail();
        $revB = SaasCmsPageRevision::where('page_id', $b->getKey())->firstOrFail();

        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.revisions.restore', [$b->getKey(), $revA->getKey()]))
            ->assertNotFound();
        $this->assertSame('B', $b->fresh()->title);

        $this->actingAs($super, 'saas')->delete(route('saas.cms.pages.destroy', $a->getKey()))
            ->assertSessionHas('success');
        $this->assertNull($a->fresh());
        $this->assertNull(SaasCmsPageRevision::find($revA->getKey()));
        $this->assertNotNull(SaasCmsPageRevision::find($revB->getKey()));
    }

    public function test_cms_list_shows_preview_and_revision_controls(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->post(route('saas.cms.pages.store'), [
            'title' => 'Kontrol Revisi', 'slug' => 'kontrol-revisi', 'content' => '<p>Isi</p>', 'status' => 'draft',
        ])->assertSessionHas('success');
        $page = SaasCmsPage::where('slug', 'kontrol-revisi')->firstOrFail();

        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk()
            ->assertSee('Pratinjau', false)
            ->assertSee('1 revisi', false)
            ->assertSee(route('saas.cms.pages.preview', $page->getKey()), false)
            ->assertSee(route('saas.cms.pages.revisions.restore', [$page->getKey(), $page->revisions()->firstOrFail()->getKey()]), false);
    }
}
