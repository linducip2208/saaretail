<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsPost;
use App\Models\Saas\SaasCmsPostRevision;

class CmsPostRevisionTest extends SaasTestCase
{
    public function test_article_create_update_restore_snapshot_sanitization_and_public_visibility(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();

        $this->actingAs($super, 'saas')->post(route('saas.cms.posts.store'), [
            'title' => 'Artikel Versi 1', 'slug' => 'artikel-revisi', 'excerpt' => 'Ringkasan 1',
            'content' => '<p>Isi versi satu</p><script>alert(1)</script><a href="javascript:alert(2)">tautan</a>',
            'meta_title' => 'Meta Artikel 1', 'meta_description' => 'Desc artikel 1',
            'status' => 'published', 'featured' => 1,
        ])->assertSessionHas('success');
        $post = SaasCmsPost::where('slug', 'artikel-revisi')->firstOrFail();
        $this->assertSame(1, $post->revisions()->count());
        $rev1 = $post->revisions()->firstOrFail();
        $this->assertStringNotContainsString('<script', (string) $rev1->content);
        $this->assertStringNotContainsString('javascript:', (string) $rev1->content);
        $this->assertStringContainsString('Isi versi satu', (string) $rev1->content);
        $this->assertSame($super->getKey(), (int) $rev1->changed_by_saas_user_id);
        $this->assertTrue($rev1->featured);

        // Artikel lama dengan revisi tetap bisa dibuat tanpa revisi (backward compatible).
        $this->actingAs($super, 'saas')->patch(route('saas.cms.posts.update', $post->getKey()), [
            'title' => 'Artikel Versi 2', 'excerpt' => 'Ringkasan 2', 'content' => '<p>Isi versi dua</p>',
            'meta_title' => 'Meta Artikel 2', 'meta_description' => 'Desc artikel 2',
            'status' => 'published', 'featured' => 0,
        ])->assertSessionHas('success');
        $post->refresh();
        $this->assertSame('Artikel Versi 2', $post->title);
        $this->assertSame(2, $post->revisions()->count());
        $this->get('/wawasan/artikel-revisi')->assertOk()->assertSee('Isi versi dua', false)->assertDontSee('Isi versi satu', false);

        // Restore revisi 1: konten/meta kembali versi 1, status publikasi & views tidak berubah diam-diam,
        // snapshot baru dibuat sehingga riwayat tetap utuh.
        $post->update(['views' => 7]);
        $this->actingAs($super, 'saas')->post(route('saas.cms.posts.revisions.restore', [$post->getKey(), $rev1->getKey()]))
            ->assertSessionHas('success');
        $post->refresh();
        $this->assertSame('Artikel Versi 1', $post->title);
        $this->assertStringContainsString('Isi versi satu', (string) $post->content);
        $this->assertSame('Meta Artikel 1', $post->meta_title);
        $this->assertSame('published', $post->status);
        $this->assertSame(7, (int) $post->views);
        $this->assertSame(3, $post->revisions()->count());
        $this->assertTrue(SaasAuditLog::where('action', 'cms.post_revision_restored')->exists());
        $this->get('/wawasan/artikel-revisi')->assertOk()->assertSee('Isi versi satu', false);

        // UI CMS menampilkan jumlah revisi & tombol pulihkan.
        $this->actingAs($super, 'saas')->get('/saas/cms')->assertOk()
            ->assertSee('3 revisi', false)
            ->assertSee(route('saas.cms.posts.revisions.restore', [$post->getKey(), $rev1->getKey()]), false);
    }

    public function test_post_revision_cross_post_rejected_draft_restore_keeps_status_and_delete_cleans(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $super = $this->makeSuperadmin();
        foreach (['post-a' => 'A', 'post-b' => 'B'] as $slug => $title) {
            $this->actingAs($super, 'saas')->post(route('saas.cms.posts.store'), [
                'title' => $title, 'slug' => $slug, 'content' => '<p>Isi '.$title.'</p>', 'status' => 'draft',
            ])->assertSessionHas('success');
        }
        $a = SaasCmsPost::where('slug', 'post-a')->firstOrFail();
        $b = SaasCmsPost::where('slug', 'post-b')->firstOrFail();
        $revA = SaasCmsPostRevision::where('post_id', $a->getKey())->firstOrFail();

        // Restore revisi post A ke post B -> 404.
        $this->actingAs($super, 'saas')->post(route('saas.cms.posts.revisions.restore', [$b->getKey(), $revA->getKey()]))
            ->assertNotFound();
        $this->assertSame('B', $b->fresh()->title);

        // Restore revisi draft setelah publish tidak menurunkan status publish diam-diam.
        $this->actingAs($super, 'saas')->patch(route('saas.cms.posts.update', $a->getKey()), [
            'title' => 'A Published', 'content' => '<p>Isi publish</p>', 'status' => 'published',
        ])->assertSessionHas('success');
        $this->assertSame('published', $a->fresh()->status);
        $this->actingAs($super, 'saas')->post(route('saas.cms.posts.revisions.restore', [$a->getKey(), $revA->getKey()]))
            ->assertSessionHas('success');
        $a->refresh();
        $this->assertSame('A', $a->title);
        $this->assertSame('published', $a->status);
        $this->assertSame(3, $a->revisions()->count());

        // Hapus artikel membersihkan revisi miliknya saja.
        $this->actingAs($super, 'saas')->delete(route('saas.cms.posts.destroy', $a->getKey()))->assertSessionHas('success');
        $this->assertNull($a->fresh());
        $this->assertNull(SaasCmsPostRevision::find($revA->getKey()));
        $this->assertSame(1, SaasCmsPostRevision::where('post_id', $b->getKey())->count());
    }
}
