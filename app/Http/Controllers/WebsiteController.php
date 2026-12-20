<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CmsArticle;
use App\Models\CmsBanner;
use App\Models\CmsCategory;
use App\Models\CmsMedia;
use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use App\Models\CmsPage;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\SystemSetting;
use App\Services\BrandService;
use App\Services\LicenseClient;
use App\Services\MediaService;
use Illuminate\Support\Str;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Kelola Website & Brand dari UI Tillora (/app) — satu-satunya antarmuka
 * admin, untuk buyer yang hanya mau bekerja di satu tempat.
 *
 * Otorisasi mengikuti permission yang sama (brand-manage,
 * license-manage, view/create/edit/delete-website).
 */
class WebsiteController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403);
    }

    // ── Identitas brand ──────────────────────────────────────────

    public function brand()
    {
        $this->need('brand-manage');

        return view('app.pages.website-brand', [
            'brand' => BrandService::all(),
            'missing' => BrandService::missingItems(),
        ]);
    }

    public function brandUpdate(Request $request)
    {
        $this->need('brand-manage');

        $data = $request->validate([
            'business_name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'primary_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'secondary_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'accent_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'contact_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'socials_text' => 'nullable|string',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,svg,webp|max:5120',
            'secondary_logo' => 'nullable|file|mimes:png,jpg,jpeg,svg,webp|max:5120',
            'favicon' => 'nullable|file|mimes:png,jpg,jpeg,svg,webp,ico|max:1024',
        ]);

        foreach (['logo' => 'primary_logo', 'secondary_logo' => 'secondary_logo', 'favicon' => 'favicon'] as $input => $key) {
            if ($request->hasFile($input)) {
                $old = (string) (BrandService::get($key) ?? '');
                // Deteksi SVG dari KONTEN (finfo), bukan nama file: `logo.svg`
                // berisi PNG aman-aman saja, tapi `logo.png` berisi SVG WAJIB
                // lewat sanitizer (anti stored-XSS via ekstensi palsu).
                $isSvg = strtolower((string) $request->file($input)->getMimeType()) === 'image/svg+xml';
                if ($isSvg) {
                    // SVG disanitasi server-side sebelum disimpan (anti stored-XSS).
                    $raw = file_get_contents($request->file($input)->getRealPath());
                    $clean = \App\Support\SvgSanitizer::clean((string) $raw);
                    if ($clean === null) {
                        return back()->withErrors([$input => 'File SVG tidak valid atau mengandung konten berbahaya.'])->withInput();
                    }
                    $path = \App\Support\Saas\TenantFiles::dir('settings').'/'.date('Ymd-His').'-'.\Illuminate\Support\Str::random(8).'.svg';
                    Storage::disk('public')->put($path, $clean);
                } else {
                    $path = $request->file($input)->store(\App\Support\Saas\TenantFiles::dir('settings'), 'public');
                }
                // Tulis DB dulu, hapus file lama setelahnya (gagal tulis
                // tidak boleh menghilangkan logo yang sedang tayang).
                BrandService::set($key, $path);
                if ($old && $old !== $path && Storage::disk('public')->exists($old)) {
                    Storage::disk('public')->delete($old);
                }
            }
        }

        BrandService::set('business_name', $data['business_name']);
        BrandService::set('legal_name', $data['legal_name'] ?? '');
        BrandService::set('primary_color', $data['primary_color']);
        BrandService::set('secondary_color', $data['secondary_color']);
        BrandService::set('accent_color', $data['accent_color']);
        BrandService::set('contact_email', $data['contact_email'] ?? '');
        BrandService::set('phone', $data['phone'] ?? '');
        $wa = preg_replace('/[^0-9]/', '', (string) ($data['whatsapp'] ?? ''));
        BrandService::set('whatsapp', $wa);
        BrandService::set('address', $data['address'] ?? '');
        BrandService::set('socials', self::socialsToJson($data['socials_text'] ?? ''));

        SystemSetting::setValue('app_name', (string) $data['business_name']);
        SystemSetting::setValue('whatsapp_number', $wa);

        try {
            \Illuminate\Support\Facades\Artisan::call('app:refresh-pwa-manifest');
        } catch (\Throwable $e) {
            // Manifest PWA tidak boleh menggagalkan simpan brand.
            \Illuminate\Support\Facades\Log::warning('Refresh PWA manifest gagal: ' . $e->getMessage());
        }

        return back()->with('success', 'Identitas brand disimpan.');
    }

    public static function socialsToJson(?string $text): string
    {
        $out = [];
        foreach (preg_split('/\r?\n/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '' || ! str_contains($line, '|')) {
                continue;
            }
            [$label, $url] = explode('|', $line, 2);
            $url = trim($url);
            if ($url === '') {
                continue;
            }
            // Hanya skema aman (anti javascript:/data: tersimpan sebagai sosial).
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if ($scheme !== '' && ! in_array($scheme, ['http', 'https', 'mailto', 'tel', 'whatsapp'], true)) {
                continue;
            }
            $out[] = ['label' => trim($label) ?: 'Link', 'url' => $url];
        }

        return json_encode(array_values($out), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    // ── Pengaturan website + konten landing ──────────────────────

    public function site()
    {
        $this->need('brand-manage');

        $g = fn ($k, $d = '') => SystemSetting::getValue($k, $d);
        $b = fn ($k, $d = true) => SystemSetting::getBool($k, $d);

        return view('app.pages.website-site', [
            'cms_enabled' => $b('cms_enabled'),
            'site_description' => $g('site_description'),
            'default_og_image' => $g('default_og_image'),
            'footer_text' => $g('footer_text'),
            'landing_hero_badge' => $g('landing_hero_badge', 'POS Retail — Mudah • Cepat • Terpercaya'),
            'landing_hero_title' => $g('landing_hero_title', 'Kelola Toko Lebih Mudah,<br>Lebih Cepat, Lebih Untung!'),
            'landing_hero_subtitle' => $g('landing_hero_subtitle', $g('hero_subheadline', '')),
            'landing_tagline' => $g('landing_tagline', 'Satu Sistem Semua Kebutuhan Retail Anda!'),
            'landing_hero_image' => $g('landing_hero_image'),
            'landing_cta_primary_label' => $g('landing_cta_primary_label', 'Coba Gratis'),
            'landing_cta_primary_url' => $g('landing_cta_primary_url', '/docs'),
            'landing_cta_secondary_label' => $g('landing_cta_secondary_label', 'Lihat Demo'),
            'landing_cta_secondary_url' => $g('landing_cta_secondary_url', '/login'),
            'landing_show_stats' => $b('landing_show_stats'),
            'landing_show_testimonials' => $b('landing_show_testimonials'),
            'landing_show_press' => $b('landing_show_press'),
            'landing_show_faq' => $b('landing_show_faq'),
            'landing_show_pricing' => $b('landing_show_pricing'),
            'landing_stat_1' => $g('landing_stat_1', '5000'),
            'landing_stat_2' => $g('landing_stat_2', '100'),
            'landing_stat_3' => $g('landing_stat_3', '50'),
            'landing_stat_4' => $g('landing_stat_4', '99'),
        ]);
    }

    public function siteUpdate(Request $request)
    {
        $this->need('brand-manage');

        $data = $request->validate([
            'site_description' => 'nullable|string|max:300',
            'default_og_image' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:500',
            'landing_hero_badge' => 'nullable|string|max:200',
            'landing_hero_title' => 'nullable|string|max:500',
            'landing_hero_subtitle' => 'nullable|string|max:500',
            'landing_tagline' => 'nullable|string|max:200',
            'landing_hero_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'landing_cta_primary_label' => 'nullable|string|max:100',
            'landing_cta_primary_url' => 'nullable|string|max:255',
            'landing_cta_secondary_label' => 'nullable|string|max:100',
            'landing_cta_secondary_url' => 'nullable|string|max:255',
            'landing_stat_1' => 'nullable|integer|min:0|max:1000000000',
            'landing_stat_2' => 'nullable|integer|min:0|max:1000000000',
            'landing_stat_3' => 'nullable|integer|min:0|max:1000000000',
            'landing_stat_4' => 'nullable|integer|min:0|max:100',
        ]);

        SystemSetting::setValue('cms_enabled', $request->boolean('cms_enabled') ? '1' : '0');
        SystemSetting::setValue('site_description', (string) ($data['site_description'] ?? ''));
        SystemSetting::setValue('default_og_image', (string) ($data['default_og_image'] ?? ''));
        SystemSetting::setValue('footer_text', (string) ($data['footer_text'] ?? ''));
        SystemSetting::setValue('landing_hero_badge', (string) ($data['landing_hero_badge'] ?? ''));
        SystemSetting::setValue('landing_hero_title', HtmlSanitizer::cleanInline($data['landing_hero_title'] ?? ''));
        SystemSetting::setValue('landing_hero_subtitle', (string) ($data['landing_hero_subtitle'] ?? ''));
        SystemSetting::setValue('landing_tagline', (string) ($data['landing_tagline'] ?? ''));
        if ($request->hasFile('landing_hero_image')) {
            $media = MediaService::store($request->file('landing_hero_image'), 'landing', auth()->id(), 'Hero homepage');
            SystemSetting::setValue('landing_hero_image', $media->path);
        }
        SystemSetting::setValue('landing_cta_primary_label', (string) ($data['landing_cta_primary_label'] ?? ''));
        SystemSetting::setValue('landing_cta_primary_url', (string) ($data['landing_cta_primary_url'] ?? ''));
        SystemSetting::setValue('landing_cta_secondary_label', (string) ($data['landing_cta_secondary_label'] ?? ''));
        SystemSetting::setValue('landing_cta_secondary_url', (string) ($data['landing_cta_secondary_url'] ?? ''));

        foreach (['landing_show_stats', 'landing_show_testimonials', 'landing_show_press', 'landing_show_faq', 'landing_show_pricing'] as $toggle) {
            SystemSetting::setValue($toggle, $request->boolean($toggle) ? '1' : '0');
        }
        foreach (['landing_stat_1', 'landing_stat_2', 'landing_stat_3', 'landing_stat_4'] as $stat) {
            SystemSetting::setValue($stat, (string) max(0, (int) ($data[$stat] ?? 0)));
        }

        return back()->with('success', 'Pengaturan website disimpan.');
    }

    // ── Dashboard Website ───────────────────────────────────────

    public function dashboard()
    {
        $this->need('view-website');

        $client = app(LicenseClient::class);
        $domain = strtolower(request()->getHost());

        return view('app.pages.website-dashboard', [
            'pageTotal' => CmsPage::count(),
            'pagePublished' => CmsPage::where('status', 'published')->count(),
            'articleTotal' => CmsArticle::count(),
            'articlePublished' => CmsArticle::where('status', 'published')->count(),
            'bannerActive' => CmsBanner::where('is_active', true)->count(),
            'menuTotal' => CmsMenu::count(),
            'menuItemTotal' => CmsMenuItem::count(),
            'mediaTotal' => CmsMedia::count(),
            'mediaBytes' => (int) CmsMedia::sum('size'),
            'brandMissing' => BrandService::missingItems(),
            'cmsEnabled' => SystemSetting::getBool('cms_enabled', true),
            'licensePayload' => $client->payload($domain),
            'recentPages' => CmsPage::orderByDesc('id')->limit(5)->get(),
            'recentArticles' => CmsArticle::orderByDesc('id')->limit(5)->get(),
        ]);
    }

    // ── Pratinjau draf (hanya berizin, tidak terindeks) ───────────

    public function pagePreview(CmsPage $page)
    {
        $this->need('view-website');

        return response()
            ->view('pages.cms-page', ['page' => $page])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function articlePreview(CmsArticle $article)
    {
        $this->need('view-website');

        return response()
            ->view('pages.cms-article', ['article' => $article->load('category')])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    // ── Halaman ──────────────────────────────────────────────────

    public function pages(Request $request)
    {
        $this->need('view-website');

        $pages = CmsPage::when($request->q, fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('app.pages.website-pages', compact('pages'));
    }

    public function pageCreate()
    {
        $this->need('create-website');

        return view('app.pages.website-page-form', ['page' => new CmsPage(['status' => 'draft'])]);
    }

    public function pageStore(Request $request)
    {
        $this->need('create-website');

        CmsPage::create($this->pageData($request));

        return redirect()->route('website.pages')->with('success', 'Halaman dibuat.');
    }

    public function pageEdit(CmsPage $page)
    {
        $this->need('edit-website');

        return view('app.pages.website-page-form', compact('page'));
    }

    public function pageUpdate(Request $request, CmsPage $page)
    {
        $this->need('edit-website');

        $page->update($this->pageData($request, $page->id));

        return redirect()->route('website.pages')->with('success', 'Halaman disimpan.');
    }

    public function pageDestroy(CmsPage $page)
    {
        $this->need('delete-website');
        $page->delete();

        return redirect()->route('website.pages')->with('success', 'Halaman dihapus.');
    }

    private function pageData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:cms_pages,slug'.($ignoreId ? ','.$ignoreId : ''),
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:300',
            'og_image' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ], [], ['slug' => 'Alamat URL']);
        $data['slug'] = empty($data['slug']) ? null : $data['slug'];

        return $data;
    }

    // ── Artikel + kategori ───────────────────────────────────────

    public function articles(Request $request)
    {
        $this->need('view-website');

        $articles = CmsArticle::with('category')
            ->when($request->q, fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->orderByDesc('id')->paginate(20)->withQueryString();
        $categories = CmsCategory::orderBy('sort_order')->orderBy('name')->get();

        return view('app.pages.website-articles', compact('articles', 'categories'));
    }

    public function categoryStore(Request $request)
    {
        $this->need('create-website');

        $request->validate(['name' => 'required|string|max:255', 'slug' => 'nullable|string|max:255|unique:cms_categories,slug'], [], ['slug' => 'Kode Kategori']);
        CmsCategory::create([
            'name' => $request->name,
            'slug' => empty($request->slug) ? null : $request->slug,
            'description' => $request->description,
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return back()->with('success', 'Kategori dibuat.');
    }

    public function categoryDestroy(CmsCategory $category)
    {
        $this->need('delete-website');
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    public function articleCreate()
    {
        $this->need('create-website');

        return view('app.pages.website-article-form', [
            'article' => new CmsArticle(['status' => 'draft']),
            'categories' => CmsCategory::orderBy('name')->get(),
        ]);
    }

    public function articleStore(Request $request)
    {
        $this->need('create-website');

        CmsArticle::create($this->articleData($request));

        return redirect()->route('website.articles')->with('success', 'Artikel dibuat.');
    }

    public function articleEdit(CmsArticle $article)
    {
        $this->need('edit-website');

        return view('app.pages.website-article-form', [
            'article' => $article,
            'categories' => CmsCategory::orderBy('name')->get(),
        ]);
    }

    public function articleUpdate(Request $request, CmsArticle $article)
    {
        $this->need('edit-website');

        $article->update($this->articleData($request, $article->id));

        return redirect()->route('website.articles')->with('success', 'Artikel disimpan.');
    }

    public function articleDestroy(CmsArticle $article)
    {
        $this->need('delete-website');
        $article->delete();

        return redirect()->route('website.articles')->with('success', 'Artikel dihapus.');
    }

    private function articleData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:cms_categories,id',
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:cms_articles,slug'.($ignoreId ? ','.$ignoreId : ''),
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'cover' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:300',
            'sort_order' => 'nullable|integer|min:0',
        ], [], ['slug' => 'Alamat URL']);
        $data['slug'] = empty($data['slug']) ? null : $data['slug'];

        return $data;
    }

    // ── Banner ───────────────────────────────────────────────────

    public function banners()
    {
        $this->need('view-website');

        return view('app.pages.website-banners', [
            'banners' => CmsBanner::orderBy('position')->orderBy('sort_order')->get(),
        ]);
    }

    public function bannerCreate()
    {
        $this->need('create-website');

        return view('app.pages.website-banner-form', ['banner' => new CmsBanner(['position' => 'hero', 'is_active' => true])]);
    }

    public function bannerStore(Request $request)
    {
        $this->need('create-website');

        CmsBanner::create($this->bannerData($request));

        return redirect()->route('website.banners')->with('success', 'Banner dibuat.');
    }

    public function bannerEdit(CmsBanner $banner)
    {
        $this->need('edit-website');

        return view('app.pages.website-banner-form', compact('banner'));
    }

    public function bannerUpdate(Request $request, CmsBanner $banner)
    {
        $this->need('edit-website');

        $banner->update($this->bannerData($request));

        return redirect()->route('website.banners')->with('success', 'Banner disimpan.');
    }

    public function bannerDestroy(CmsBanner $banner)
    {
        $this->need('delete-website');
        $banner->delete();

        return redirect()->route('website.banners')->with('success', 'Banner dihapus.');
    }

    private function bannerData(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'required|string|max:255',
            'link_url' => 'nullable|url|max:255',
            'position' => 'required|in:'.implode(',', CmsBanner::POSITIONS),
            'sort_order' => 'nullable|integer|min:0',
            'cta_text' => 'nullable|string|max:100',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    // ── Menu + item ──────────────────────────────────────────────

    public function menus()
    {
        $this->need('view-website');

        return view('app.pages.website-menus', [
            'menus' => CmsMenu::withCount('items')->orderBy('id')->get(),
        ]);
    }

    public function menuStore(Request $request)
    {
        $this->need('create-website');

        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|in:'.implode(',', CmsMenu::LOCATIONS).'|unique:cms_menus,location',
        ]);
        CmsMenu::create($request->only(['name', 'location']));

        return back()->with('success', 'Menu dibuat.');
    }

    public function menuEdit(CmsMenu $menu)
    {
        $this->need('edit-website');

        $menu->load(['items' => fn ($q) => $q->orderBy('sort_order')]);

        return view('app.pages.website-menu-form', compact('menu'));
    }

    public function menuUpdate(Request $request, CmsMenu $menu)
    {
        $this->need('edit-website');

        $request->validate(['name' => 'required|string|max:255']);
        $menu->update(['name' => $request->name]);

        return back()->with('success', 'Menu disimpan.');
    }

    public function menuDestroy(CmsMenu $menu)
    {
        $this->need('delete-website');
        $menu->delete();

        return redirect()->route('website.menus')->with('success', 'Menu dihapus.');
    }

    public function menuItemStore(Request $request, CmsMenu $menu)
    {
        $this->need('create-website');

        $request->validate([
            'label' => 'required|string|max:255',
            'url' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:cms_menu_items,id',
            'target' => 'required|in:_self,_blank',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $menu->items()->create($request->only(['label', 'url', 'parent_id', 'target', 'sort_order']) + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'Item menu ditambahkan.');
    }

    public function menuItemDestroy(CmsMenu $menu, CmsMenuItem $item)
    {
        $this->need('delete-website');
        abort_if($item->menu_id !== $menu->id, 404);
        $item->delete();

        return back()->with('success', 'Item menu dihapus.');
    }

    // ── Media ────────────────────────────────────────────────────

    public function media(Request $request)
    {
        $this->need('view-website');

        $files = CmsMedia::when($request->q, fn ($q) => $q->where('filename', 'like', '%'.$request->q.'%'))
            ->when($request->type === 'image', fn ($q) => $q->where('mime', 'like', 'image/%'))
            ->when($request->type === 'video', fn ($q) => $q->where('mime', 'like', 'video/%'))
            ->when($request->type === 'other', fn ($q) => $q->where('mime', 'not like', 'image/%')->where('mime', 'not like', 'video/%'))
            ->orderByDesc('id')->paginate(24)->withQueryString();

        return view('app.pages.website-media', compact('files'));
    }

    public function mediaUpload(Request $request)
    {
        $this->need('create-website');

        $request->validate([
            'file' => 'nullable|file|max:5120',
            'files' => 'nullable|array|max:10',
            'files.*' => 'file|max:5120',
            'folder' => 'required|string|max:50|regex:/^[a-z0-9\-_]+$/i',
            'alt' => 'nullable|string|max:255',
        ]);

        $uploads = $request->hasFile('files') ? $request->file('files') : [];
        if ($request->hasFile('file')) {
            $uploads[] = $request->file('file');
        }
        abort_if(empty($uploads), 422, 'Pilih minimal 1 file.');

        $mimeBlock = ['application/x-php', 'text/x-php', 'application/x-sh', 'text/html'];
        foreach ($uploads as $up) {
            abort_if(in_array($up->getMimeType(), $mimeBlock, true), 422, 'Tipe file tidak diizinkan: ' . $up->getClientOriginalName());
            MediaService::store($up, $request->folder, auth()->id(), $request->alt);
        }

        return back()->with('success', count($uploads) . ' file diunggah.');
    }

    public function mediaAltUpdate(Request $request, CmsMedia $media)
    {
        $this->need('edit-website');

        $request->validate(['alt' => 'nullable|string|max:255']);
        $media->update(['alt' => $request->alt]);

        return back()->with('success', 'Alt text disimpan.');
    }

    public function mediaDestroy(CmsMedia $media)
    {
        $this->need('delete-website');

        try {
            MediaService::delete($media);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Media dihapus.');
    }

    // ── Lisensi ──────────────────────────────────────────────────

    public function license()
    {
        $this->need('license-manage');

        $client = app(LicenseClient::class);
        $domain = strtolower(request()->getHost());

        return view('app.pages.website-license', [
            'domain' => $domain,
            'payload' => $client->payload($domain),
            'heartbeat' => $client->heartbeatState(),
        ]);
    }

    public function licenseDeactivate()
    {
        $this->need('license-manage');

        $client = app(LicenseClient::class);
        $domain = strtolower(request()->getHost());
        $payload = $client->payload($domain);
        $client->clearLock();

        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'license.deactivate',
                'model_type' => 'license',
                'model_id' => 0,
                'old_values' => ['domain' => $domain, 'installation_id' => $payload['data']['installation_id'] ?? null],
                'new_values' => ['status' => 'deactivated'],
                'ip_address' => request()->ip(),
                'user_agent' => (string) request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Audit tidak boleh menggagalkan deaktivasi.
        }

        return redirect('/__pair')->with('pair_notice', 'Lisensi dinonaktifkan. Silakan pairing ulang.');
    }

    // ── Blog ─────────────────────────────────────────────────────

    private function blogSlug(string $title, mixed $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
        $slug = $base;
        $i = 2;
        while (BlogPost::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function blogData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug' . ($ignoreId ? ',' . $ignoreId : ''),
            'category_id' => 'nullable|exists:blog_categories,id',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:300',
        ], [], ['slug' => 'Alamat URL']);

        $slug = $data['slug'] ?? null;
        unset($data['slug'], $data['featured_image']);
        $data['slug'] = empty($slug) ? $this->blogSlug($data['title'], $ignoreId) : $slug;
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }

    public function blogCreate()
    {
        $this->need('create-website');

        return view('app.pages.blog-post-form', [
            'post' => new BlogPost(['is_published' => false]),
            'categories' => BlogCategory::orderBy('name')->get(),
        ]);
    }

    public function blogStore(Request $request)
    {
        $this->need('create-website');

        $data = $this->blogData($request);
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store(\App\Support\Saas\TenantFiles::dir('blog'), 'public');
        }
        $data['author_id'] = auth()->id();
        BlogPost::create($data);

        return redirect('/app/blog-posts')->with('success', 'Artikel blog dibuat.');
    }

    public function blogEdit(BlogPost $post)
    {
        $this->need('edit-website');

        return view('app.pages.blog-post-form', [
            'post' => $post,
            'categories' => BlogCategory::orderBy('name')->get(),
        ]);
    }

    public function blogUpdate(Request $request, BlogPost $post)
    {
        $this->need('edit-website');

        $data = $this->blogData($request, $post->id);
        if ($request->hasFile('featured_image')) {
            if ($post->featured_image && Storage::disk('public')->exists($post->featured_image)) {
                Storage::disk('public')->delete($post->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')->store(\App\Support\Saas\TenantFiles::dir('blog'), 'public');
        }
        $post->update($data);

        return redirect('/app/blog-posts')->with('success', 'Artikel blog disimpan.');
    }

    public function blogDestroy(BlogPost $post)
    {
        $this->need('delete-website');
        $post->delete();

        return redirect('/app/blog-posts')->with('success', 'Artikel blog dihapus.');
    }

    public function blogCategoryStore(Request $request)
    {
        $this->need('create-website');

        $request->validate(['name' => 'required|string|max:255']);
        $base = Str::slug($request->name) ?: 'kategori';
        $slug = $base;
        $i = 2;
        while (BlogCategory::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        BlogCategory::create(['name' => $request->name, 'slug' => $slug]);

        return back()->with('success', 'Kategori blog dibuat.');
    }

    public function blogCategoryDestroy(BlogCategory $category)
    {
        $this->need('delete-website');
        $category->delete();

        return back()->with('success', 'Kategori blog dihapus.');
    }
}
