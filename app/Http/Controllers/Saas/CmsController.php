<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsBanner;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasLead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * CMS & marketing central: halaman publik, banner, dan leads/demo request.
 */
class CmsController extends Controller
{
    public function index()
    {
        return view('saas.cms', [
            'pages' => SaasCmsPage::orderBy('title')->get(),
            'banners' => SaasCmsBanner::orderBy('position')->orderBy('id')->get(),
            'leads' => SaasLead::latest('id')->paginate(30),
        ]);
    }

    public function pageStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'slug' => 'nullable|string|max:190|unique:central.saas_cms_pages,slug',
            'content' => 'nullable|string|max:50000',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published',
        ]);
        $slug = $data['slug'] ? Str::slug($data['slug']) : Str::slug($data['title']);
        $base = $slug;
        $i = 1;
        while (SaasCmsPage::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }
        SaasCmsPage::create([
            'slug' => $slug,
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $data['status'],
            'published_at' => $data['status'] === 'published' ? now() : null,
        ]);
        $this->audit('cms.page_created', 'Halaman '.$slug.' dibuat.');

        return back()->with('success', 'Halaman '.$slug.' dibuat.');
    }

    public function pageUpdate(Request $request, SaasCmsPage $page)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'content' => 'nullable|string|max:50000',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published',
        ]);
        $page->update([
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $data['status'],
            'published_at' => $data['status'] === 'published' ? ($page->published_at ?? now()) : null,
        ]);

        return back()->with('success', 'Halaman diperbarui.');
    }

    public function pageDestroy(SaasCmsPage $page)
    {
        $page->delete();

        return back()->with('success', 'Halaman dihapus.');
    }

    public function bannerStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'subtitle' => 'nullable|string|max:255',
            'image_url' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:0',
        ]);
        SaasCmsBanner::create($data + ['active' => true]);
        $this->audit('cms.banner_created', 'Banner '.$data['title'].' dibuat.');

        return back()->with('success', 'Banner dibuat.');
    }

    public function bannerUpdate(Request $request, SaasCmsBanner $banner)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'subtitle' => 'nullable|string|max:255',
            'image_url' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
        ]);
        $banner->update([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'position' => $data['position'] ?? 0,
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Banner diperbarui.');
    }

    public function bannerDestroy(SaasCmsBanner $banner)
    {
        $banner->delete();

        return back()->with('success', 'Banner dihapus.');
    }

    public function leadUpdate(Request $request, SaasLead $lead)
    {
        $data = $request->validate(['status' => 'required|in:new,contacted,qualified,won,lost']);
        $lead->update(['status' => $data['status']]);

        return back()->with('success', 'Status lead diperbarui.');
    }

    private function audit(string $action, string $detail): void
    {
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
