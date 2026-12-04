<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogAppTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@blog.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        $r = \App\Models\Role::firstOrCreate(['slug' => 'kasir-test'], ['name' => 'Kasir Test']);
        foreach (['pos-access', 'view-transaksi', 'view-inventori', 'view-operasional'] as $slug) {
            $p = \App\Models\Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => 'test']);
            $r->permissions()->syncWithoutDetaching([$p->id]);
        }
        $u = User::create([
            'name' => 'Kasir', 'email' => 'kasir@blog.test',
            'password' => 'password', 'role' => 'kasir-test', 'active' => true,
        ]);
        $u->assignRole($r);

        return $u;
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/website/blog/baru')->assertRedirect('/login');
        $this->post('/app/website/blog', [])->assertRedirect('/login');
    }

    public function test_kasir_ditolak(): void
    {
        $this->actingAs($this->kasir());
        $this->get('/app/website/blog/baru')->assertForbidden();
        $this->post('/app/website/blog', ['title' => 'X', 'content' => 'Y'])->assertForbidden();
    }

    public function test_crud_artikel_dan_slug_otomatis(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/blog', [
            'title' => 'Tips Kasir Hebat', 'content' => '<p>Isi</p><script>alert(1)</script>',
            'is_published' => '1', 'published_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/app/blog-posts');

        $post = BlogPost::where('slug', 'tips-kasir-hebat')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $post->content);
        $this->get('/blog/tips-kasir-hebat')->assertOk();

        $this->put("/app/website/blog/{$post->slug}", [
            'title' => 'Tips Kasir Hebat Sekali', 'content' => 'Isi baru',
        ])->assertRedirect('/app/blog-posts');
        $this->get('/blog/tips-kasir-hebat-sekali')->assertNotFound();

        $this->delete('/app/website/blog/' . $post->fresh()->slug)->assertRedirect('/app/blog-posts');
        $this->assertSame(0, BlogPost::count());
    }

    public function test_upload_gambar(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());

        $this->post('/app/website/blog', [
            'title' => 'Dengan Gambar', 'content' => 'isi', 'status' => 'draft',
            'featured_image' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertRedirect('/app/blog-posts');

        $post = BlogPost::where('slug', 'dengan-gambar')->firstOrFail();
        $this->assertNotNull($post->featured_image);
        Storage::disk('public')->assertExists($post->featured_image);
    }

    public function test_kategori_crud(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/website/blog-kategori', ['name' => 'Tips'])->assertRedirect();
        $cat = BlogCategory::where('slug', 'tips')->firstOrFail();

        $this->delete("/app/website/blog-kategori/{$cat->slug}")->assertRedirect();
        $this->assertSame(0, BlogCategory::count());
    }
}
