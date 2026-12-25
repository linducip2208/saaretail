<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasCmsBanner;
use App\Models\Saas\SaasCmsCategory;
use App\Models\Saas\SaasCmsFaq;
use App\Models\Saas\SaasCmsMedia;
use App\Models\Saas\SaasCmsMenu;
use App\Models\Saas\SaasCmsMenuItem;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasCmsPageRevision;
use App\Models\Saas\SaasCmsPost;
use App\Models\Saas\SaasCmsPostRevision;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasCmsTestimonial;
use App\Models\Saas\SaasLandingEvent;
use App\Models\Saas\SaasLead;
use App\Models\Saas\SaasRedirect;
use App\Services\Saas\CmsService;
use App\Services\Saas\LandingContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * CMS & marketing central (v2.31.0): halaman, artikel/blog, kategori,
 * banner, FAQ, testimonial, menu builder, media library, pengaturan, leads.
 */
class CmsController extends Controller
{
    public function __construct(
        private CmsService $cms,
        private LandingContentService $landingContent,
        private \App\Services\Saas\LandingAssetService $landingAssets,
        private \App\Services\Saas\LandingFormService $landingForm,
        private \App\Services\Saas\LandingSectionLayoutService $sectionLayout,
    ) {}

    public function landingEditor()
    {
        $resolved = $this->landingContent->resolve();

        return view('saas.cms-landing', [
            'resolved' => $resolved,
            'values' => $resolved['values'],
            'template' => $resolved['template'],
            'templates' => $this->landingContent->templates(),
            'groups' => $this->landingContent->groupedFields(),
            'sections' => $this->landingContent->sections(),
            'sectionStyles' => \App\Services\Saas\LandingContentService::SECTION_STYLES,
            'sectionAligns' => \App\Services\Saas\LandingContentService::SECTION_ALIGNS,
            'assets' => $this->landingAssets->resolve(),
            'canManageAssets' => (bool) auth('saas')->user()?->hasPermission('cms.assets'),
            'contactFields' => $this->landingForm->fields(),
            'formTypes' => \App\Services\Saas\LandingFormService::TYPES,
            'sectionLayout' => $this->sectionLayout->layout(),
        ]);
    }

    /** Simpan urutan & visibilitas section bawaan landing (drag-drop/up-down). */
    public function landingSectionLayoutUpdate(Request $request)
    {
        $keys = implode(',', array_keys(\App\Services\Saas\LandingSectionLayoutService::SECTIONS));
        $data = $request->validate([
            'layout' => 'required|array|min:1|max:20',
            'layout.*.key' => 'required|string|in:'.$keys,
            'layout.*.visible' => 'nullable|boolean',
        ]);
        $rows = [];
        foreach ($data['layout'] as $row) {
            $rows[] = ['key' => $row['key'], 'visible' => (bool) ($row['visible'] ?? false)];
        }
        $this->sectionLayout->save($rows);
        $saved = $this->sectionLayout->layout();
        $this->audit('cms.landing_section_layout_updated', 'Urutan/visibilitas section bawaan landing diperbarui ('.count($saved).' section).');

        return redirect()->route('saas.cms.landing')->with('success', 'Urutan & visibilitas section landing disimpan.');
    }

    /** Simpan field kustom form kontak landing (form builder). */
    public function landingContactFormUpdate(Request $request)
    {
        $types = implode(',', array_keys(\App\Services\Saas\LandingFormService::TYPES));
        $data = $request->validate([
            'fields' => 'nullable|array|max:20',
            'fields.*.id' => 'nullable|string|max:64',
            'fields.*.key' => 'nullable|string|max:60',
            'fields.*.label' => 'nullable|string|max:120',
            'fields.*.type' => 'nullable|in:'.$types,
            'fields.*.required' => 'nullable|boolean',
            'fields.*.active' => 'nullable|boolean',
            'fields.*.placeholder' => 'nullable|string|max:190',
            'fields.*.options' => 'nullable|string|max:1000',
        ]);
        $rows = [];
        foreach ($data['fields'] ?? [] as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $rows[] = [
                'id' => $row['id'] ?? null,
                'key' => $row['key'] ?? '',
                'label' => $label,
                'type' => $row['type'] ?? 'text',
                'required' => (bool) ($row['required'] ?? false),
                'active' => (bool) ($row['active'] ?? false),
                'placeholder' => $row['placeholder'] ?? '',
                'options' => $row['options'] ?? '',
            ];
        }
        $this->landingForm->save($rows);
        $saved = $this->landingForm->fields();
        $this->audit('cms.landing_form_updated', 'Form builder kontak landing diperbarui ('.count($saved).' field).');

        return redirect()->route('saas.cms.landing')->with('success', 'Form builder kontak disimpan ('.count($saved).' field).');
    }

    /** Simpan custom CSS/JS landing (permission terpisah cms.assets). */
    public function landingAssetsUpdate(Request $request)
    {
        $data = $request->validate([
            'landing_custom_css' => 'nullable|string|max:50000',
            'landing_custom_js' => 'nullable|string|max:50000',
            'landing_custom_js_enabled' => 'nullable|boolean',
        ]);
        $this->landingAssets->save([
            'landing_custom_css' => $data['landing_custom_css'] ?? '',
            'landing_custom_js' => $data['landing_custom_js'] ?? '',
            'landing_custom_js_enabled' => (bool) ($data['landing_custom_js_enabled'] ?? false),
        ]);
        $this->audit('cms.landing_assets_updated', 'Custom CSS/scripts landing diperbarui.');

        return redirect()->route('saas.cms.landing')->with('success', 'Custom CSS & scripts landing disimpan.');
    }

    /** Simpan blok section kustom landing (tambah/duplikat/urut/hapus dari editor). */
    public function landingSectionsUpdate(Request $request)
    {
        $data = $request->validate([
            'sections' => 'nullable|array|max:30',
            'sections.*.id' => 'nullable|string|max:64',
            'sections.*.title' => 'nullable|string|max:190',
            'sections.*.body' => 'nullable|string|max:20000',
            'sections.*.style' => 'nullable|in:light,tint,dark',
            'sections.*.align' => 'nullable|in:left,center',
            'sections.*.active' => 'nullable|boolean',
        ]);
        $rows = [];
        foreach ($data['sections'] ?? [] as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $body = trim((string) ($row['body'] ?? ''));
            if ($title === '' && $body === '') {
                continue;
            }
            $rows[] = [
                'id' => $row['id'] ?? null,
                'title' => $title,
                'body' => $body,
                'style' => $row['style'] ?? 'light',
                'align' => $row['align'] ?? 'left',
                'active' => (bool) ($row['active'] ?? false),
            ];
        }
        $this->landingContent->saveSections($rows);
        $saved = $this->landingContent->sections();
        $this->audit('cms.landing_sections_updated', 'Section kustom landing diperbarui ('.count($saved).' blok).');

        return redirect()->route('saas.cms.landing')->with('success', 'Section kustom landing disimpan ('.count($saved).' blok).');
    }

    public function landingUpdate(Request $request)
    {
        $fields = $this->landingContent->fields();
        $rules = [
            'landing_template' => 'required|in:'.implode(',', array_keys($this->landingContent->templates())),
        ];
        foreach ($fields as $key => $def) {
            $keyRules = ['nullable', 'string', 'max:'.((int) ($def['max'] ?? 5000))];
            if ($key === 'landing_features_cta_url') {
                $keyRules[] = function ($attribute, $value, $fail) {
                    if ($value !== null && $value !== '' && ! str_starts_with((string) $value, '/') && ! preg_match('#^https?://#i', (string) $value)) {
                        $fail('URL tombol fitur harus relatif (/...) atau http(s)://.');
                    }
                };
            }
            $rules[$key] = $keyRules;
        }
        $data = $request->validate($rules);

        $payload = ['landing_template' => $data['landing_template']];
        foreach (array_keys($fields) as $key) {
            if ($request->exists($key)) {
                $payload[$key] = $data[$key] ?? '';
            }
        }
        $this->landingContent->save($payload);
        $this->audit('cms.landing_updated', 'Konten & template landing SAAS CORE diperbarui (template: '.$payload['landing_template'].').');

        return redirect()->route('saas.cms.landing')->with('success', 'Landing page CMS disimpan. Template aktif: '.$payload['landing_template'].'.');
    }

    public function landingReset()
    {
        $this->landingContent->reset();
        $this->landingAssets->reset();
        $this->landingForm->reset();
        $this->sectionLayout->reset();
        $this->audit('cms.landing_reset', 'Konten, template, section & aset landing SAAS CORE dikembalikan ke default.');

        return redirect()->route('saas.cms.landing')->with('success', 'Konten & template landing dikembalikan ke default (mockup SAAS CORE).');
    }

    /** Analitik landing: page view, unique visitor, sumber UTM, konversi lead. */
    public function landingAnalytics(Request $request)
    {
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 30, 90, 365], true) ? $days : 30;
        $from = now()->subDays($days - 1)->startOfDay();

        $events = SaasLandingEvent::where('created_at', '>=', $from);
        $pageViews = (clone $events)->where('event', 'page_view')->count();
        $uniqueVisitors = (clone $events)->where('event', 'page_view')->distinct('visitor_id')->count('visitor_id');
        $leadEvents = (clone $events)->where('event', 'lead_submit')->count();
        $leadsQuery = SaasLead::where('created_at', '>=', $from);
        $leadsCount = (clone $leadsQuery)->count();
        $attributedLeads = (clone $leadsQuery)->where(function ($q) {
            $q->whereNotNull('utm_source')->orWhereNotNull('utm_campaign')->orWhereNotNull('referrer');
        })->count();

        $topSources = (clone $events)->where('event', 'page_view')->whereNotNull('utm_source')
            ->selectRaw('utm_source, COUNT(*) as total')->groupBy('utm_source')->orderByDesc('total')->limit(10)->get();
        $topCampaigns = (clone $events)->where('event', 'page_view')->whereNotNull('utm_campaign')
            ->selectRaw('utm_campaign, COUNT(*) as total')->groupBy('utm_campaign')->orderByDesc('total')->limit(10)->get();
        $topPages = (clone $events)->where('event', 'page_view')
            ->selectRaw('path, COUNT(*) as total')->groupBy('path')->orderByDesc('total')->limit(10)->get();
        $topReferrers = (clone $events)->where('event', 'page_view')->whereNotNull('referrer')->where('referrer', '!=', '')
            ->selectRaw('referrer, COUNT(*) as total')->groupBy('referrer')->orderByDesc('total')->limit(8)->get();
        $leadSources = (clone $leadsQuery)->selectRaw('COALESCE(utm_source, source) as label, COUNT(*) as total')
            ->groupBy('label')->orderByDesc('total')->limit(10)->get();
        $recentLeads = (clone $leadsQuery)->latest('id')->limit(20)->get();

        return view('saas.cms-landing-analytics', [
            'days' => $days,
            'from' => $from,
            'metrics' => [
                'page_views' => $pageViews,
                'unique_visitors' => $uniqueVisitors,
                'leads' => $leadsCount,
                'lead_events' => $leadEvents,
                'attributed_leads' => $attributedLeads,
                'conversion_rate' => $pageViews > 0 ? round(($leadEvents / $pageViews) * 100, 2) : 0.0,
            ],
            'topSources' => $topSources,
            'topCampaigns' => $topCampaigns,
            'topPages' => $topPages,
            'topReferrers' => $topReferrers,
            'leadSources' => $leadSources,
            'recentLeads' => $recentLeads,
        ]);
    }

    public function seoAudit(\App\Services\Saas\CmsSeoAuditService $audit)
    {
        return view('saas.cms-seo-audit', $audit->audit());
    }

    public function index(Request $request)
    {
        $leadQuery = SaasLead::latest('id');
        if ($status = $request->input('lead_status')) {
            $leadQuery->where('status', $status);
        }
        if ($q = trim((string) $request->input('lead_q'))) {
            $leadQuery->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')
                ->orWhere('email', 'like', '%'.$q.'%')->orWhere('company', 'like', '%'.$q.'%'));
        }

        return view('saas.cms', [
            'pages' => SaasCmsPage::with(['revisions' => fn ($q) => $q->limit(5)])->withCount('revisions')
                ->orderBy('sort_order')->orderBy('title')->get(),
            'banners' => SaasCmsBanner::orderBy('position')->orderBy('id')->get(),
            'leads' => $leadQuery->paginate(30)->withQueryString(),
            'categories' => SaasCmsCategory::orderBy('sort_order')->orderBy('name')->get(),
            'posts' => SaasCmsPost::with(['category', 'revisions' => fn ($q) => $q->latest('id')->limit(5)])
                ->withCount('revisions')->latest('id')->limit(100)->get(),
            'faqs' => SaasCmsFaq::orderBy('sort_order')->orderBy('id')->get(),
            'testimonials' => SaasCmsTestimonial::orderBy('sort_order')->orderBy('id')->get(),
            'menus' => SaasCmsMenu::with('items')->orderBy('name')->get(),
            'media' => SaasCmsMedia::latest('id')->limit(100)->get(),
            'settings' => SaasCmsSetting::pluck('value', 'key')->all(),
            'leadFilters' => $request->only(['lead_status', 'lead_q']),
            'redirects' => SaasRedirect::orderBy('source_path')->get(),
        ]);
    }

    public function redirectStore(Request $request)
    {
        $data = $this->validateRedirect($request);
        SaasRedirect::create($data + ['hits' => 0]);
        $this->audit('cms.redirect_created', 'Redirect '.$data['source_path'].' -> '.$data['target_url'].' ('.$data['status_code'].').');

        return back()->with('success', 'Redirect '.$data['source_path'].' dibuat.');
    }

    public function redirectUpdate(Request $request, SaasRedirect $redirect)
    {
        $data = $this->validateRedirect($request, $redirect);
        $redirect->update($data);
        $this->audit('cms.redirect_updated', 'Redirect '.$data['source_path'].' -> '.$data['target_url'].' ('.$data['status_code'].').');

        return back()->with('success', 'Redirect diperbarui.');
    }

    public function redirectDestroy(SaasRedirect $redirect)
    {
        $path = $redirect->source_path;
        $redirect->delete();
        $this->audit('cms.redirect_deleted', 'Redirect '.$path.' dihapus.');

        return back()->with('success', 'Redirect dihapus.');
    }

    /** @return array{source_path:string,target_url:string,status_code:int,active:bool} */
    private function validateRedirect(Request $request, ?SaasRedirect $redirect = null): array
    {
        if ($request->filled('source_path')) {
            $path = '/'.trim((string) $request->input('source_path'), '/');
            $request->merge(['source_path' => $path]);
        }
        $reserved = ['/saas', '/api', '/app', '/pos', '/__pair', '/.well-known', '/login', '/logout', '/daftar', '/register', '/lanjut', '/verifikasi', '/up', '/docs', '/manifest', '/sw.js', '/'];
        $data = $request->validate([
            'source_path' => [
                'required', 'string', 'max:255', 'regex:@^/[A-Za-z0-9\-._~/]*$@',
                \Illuminate\Validation\Rule::unique('central.saas_redirects', 'source_path')->ignore($redirect?->getKey()),
                function ($attribute, $value, $fail) use ($reserved) {
                    foreach ($reserved as $prefix) {
                        if ($value === $prefix || ($prefix !== '/' && str_starts_with($value, $prefix.'/'))) {
                            $fail('Path '.$value.' adalah area sistem dan tidak boleh di-redirect.');
                            return;
                        }
                    }
                },
            ],
            'target_url' => ['required', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (preg_match('/[\x00-\x1F\x7F\s]/', (string) $value)) {
                    $fail('Target URL mengandung karakter tidak valid.');
                    return;
                }
                if (str_starts_with((string) $value, '//')) {
                    $fail('Target URL tidak boleh protocol-relative.');
                    return;
                }
                $isLocal = (bool) preg_match('@^/[A-Za-z0-9\-._~/?=&%#]*$@', (string) $value);
                $isHttp = (bool) preg_match('#^https?://[^\s]+$#i', (string) $value);
                if (! $isLocal && ! $isHttp) {
                    $fail('Target URL harus path relatif (/...) atau http(s)://.');
                }
            }],
            'status_code' => 'required|integer|in:301,302,307,308',
            'active' => 'nullable|boolean',
        ], [], ['source_path' => 'path sumber', 'target_url' => 'target URL', 'status_code' => 'status code']);

        if (rtrim($data['target_url'], '/') === rtrim($data['source_path'], '/')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['target_url' => 'Target URL tidak boleh sama dengan path sumber.']);
        }

        return [
            'source_path' => $data['source_path'],
            'target_url' => $data['target_url'],
            'status_code' => (int) $data['status_code'],
            'active' => array_key_exists('active', $data) ? (bool) $data['active'] : true,
        ];
    }

    // ── Pages ────────────────────────────────────────────────────────────────

    public function pageStore(Request $request)
    {
        $data = $this->validatePage($request);
        $slug = $data['slug'] ? Str::slug($data['slug']) : $this->cms->uniqueSlug($data['title'], SaasCmsPage::class);
        if (SaasCmsPage::where('slug', $slug)->exists()) {
            $slug = $this->cms->uniqueSlug($slug, SaasCmsPage::class);
        }
        $state = $this->cms->resolvePublishState($data['status'], $data['published_at'] ?? null);
        $page = SaasCmsPage::create([
            'slug' => $slug,
            'title' => $data['title'],
            'content' => $this->cms->sanitize($data['content'] ?? null),
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'template' => $data['template'] ?? 'default',
            'author_name' => $data['author_name'] ?? null,
            'tags' => $this->cms->normalizeTags($data['tags'] ?? null),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $state['status'],
            'published_at' => $state['published_at'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'show_in_menu' => $request->boolean('show_in_menu'),
        ]);
        $this->snapshotPage($page);
        $this->audit('cms.page_created', 'Halaman '.$slug.' dibuat.');

        return back()->with('success', 'Halaman '.$slug.' dibuat.');
    }

    public function pageUpdate(Request $request, SaasCmsPage $page)
    {
        $data = $this->validatePage($request, true);
        $state = $this->cms->resolvePublishState($data['status'], $data['published_at'] ?? null, $page->published_at);
        $page->update([
            'title' => $data['title'],
            'content' => $this->cms->sanitize($data['content'] ?? null),
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'template' => $data['template'] ?? 'default',
            'author_name' => $data['author_name'] ?? null,
            'tags' => $this->cms->normalizeTags($data['tags'] ?? null),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $state['status'],
            'published_at' => $state['published_at'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'show_in_menu' => $request->boolean('show_in_menu'),
        ]);
        $this->snapshotPage($page->fresh());
        $this->audit('cms.page_updated', 'Halaman '.$page->slug.' diperbarui.');

        return back()->with('success', 'Halaman diperbarui.');
    }

    public function pagePreview(SaasCmsPage $page)
    {
        return response()
            ->view('saas.cms-preview', ['page' => $page])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function pageRevisionRestore(SaasCmsPage $page, SaasCmsPageRevision $revision)
    {
        abort_unless((int) $revision->page_id === (int) $page->getKey(), 404);
        $page->update([
            'title' => $revision->title,
            'content' => $revision->content,
            'cover_image_url' => $revision->cover_image_url,
            'template' => $revision->template ?: 'default',
            'author_name' => $revision->author_name,
            'tags' => $revision->tags,
            'meta_title' => $revision->meta_title,
            'meta_description' => $revision->meta_description,
            'sort_order' => (int) $revision->sort_order,
            'show_in_menu' => (bool) $revision->show_in_menu,
        ]);
        $this->snapshotPage($page->fresh());
        $this->audit('cms.page_revision_restored', 'Revisi #'.$revision->getKey().' halaman '.$page->slug.' dipulihkan.');

        return back()->with('success', 'Revisi #'.$revision->getKey().' dipulihkan ke halaman '.$page->slug.'.');
    }

    public function pageDestroy(SaasCmsPage $page)
    {
        $page->revisions()->delete();
        $page->delete();

        return back()->with('success', 'Halaman dihapus.');
    }

    private function snapshotPage(SaasCmsPage $page): SaasCmsPageRevision
    {
        return SaasCmsPageRevision::create([
            'page_id' => $page->getKey(),
            'title' => $page->title,
            'content' => $page->content,
            'cover_image_url' => $page->cover_image_url,
            'template' => $page->template ?: 'default',
            'author_name' => $page->author_name,
            'tags' => $page->tags,
            'meta_title' => $page->meta_title,
            'meta_description' => $page->meta_description,
            'sort_order' => (int) $page->sort_order,
            'show_in_menu' => (bool) $page->show_in_menu,
            'changed_by_saas_user_id' => Auth::guard('saas')->id(),
        ]);
    }

    private function validatePage(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'title' => 'required|string|max:190',
            'slug' => 'nullable|string|max:190',
            'content' => 'nullable|string|max:100000',
            'cover_image_url' => 'nullable|string|max:500',
            'template' => 'nullable|in:default,landing,faq,contact,legal',
            'author_name' => 'nullable|string|max:120',
            'tags' => 'nullable|string|max:1000',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published,scheduled',
            'published_at' => 'nullable|date',
            'sort_order' => 'nullable|integer|min:0',
        ], [], ['slug' => 'Alamat URL']);
    }

    // ── Categories ───────────────────────────────────────────────────────────

    public function categoryStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ], [], ['slug' => 'Kode Kategori', 'name' => 'Nama Kategori']);
        $slug = $data['slug'] ? Str::slug($data['slug']) : $this->cms->uniqueSlug($data['name'], SaasCmsCategory::class);
        if (SaasCmsCategory::where('slug', $slug)->exists()) {
            $slug = $this->cms->uniqueSlug($slug, SaasCmsCategory::class);
        }
        SaasCmsCategory::create([
            'slug' => $slug, 'name' => $data['name'], 'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0), 'active' => $request->boolean('active', true),
        ]);
        $this->audit('cms.category_created', 'Kategori '.$slug.' dibuat.');

        return back()->with('success', 'Kategori '.$slug.' dibuat.');
    }

    public function categoryUpdate(Request $request, SaasCmsCategory $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $category->update([
            'name' => $data['name'], 'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0), 'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function categoryDestroy(SaasCmsCategory $category)
    {
        SaasCmsPost::where('category_id', $category->getKey())->update(['category_id' => null]);
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    // ── Posts / Blog ─────────────────────────────────────────────────────────

    public function postStore(Request $request)
    {
        $data = $this->validatePost($request);
        $slug = $data['slug'] ? Str::slug($data['slug']) : $this->cms->uniqueSlug($data['title'], SaasCmsPost::class);
        if (SaasCmsPost::where('slug', $slug)->exists()) {
            $slug = $this->cms->uniqueSlug($slug, SaasCmsPost::class);
        }
        $state = $this->cms->resolvePublishState($data['status'], $data['published_at'] ?? null);
        $post = SaasCmsPost::create([
            'category_id' => $data['category_id'] ?? null,
            'slug' => $slug,
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $this->cms->sanitize($data['content'] ?? null),
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'author_name' => $data['author_name'] ?? null,
            'tags' => $this->cms->normalizeTags($data['tags'] ?? null),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $state['status'],
            'published_at' => $state['published_at'],
            'featured' => $request->boolean('featured'),
        ]);
        $this->snapshotPost($post->fresh());
        $this->audit('cms.post_created', 'Artikel '.$slug.' dibuat.');

        return back()->with('success', 'Artikel '.$slug.' dibuat.');
    }

    public function postUpdate(Request $request, SaasCmsPost $post)
    {
        $data = $this->validatePost($request);
        $state = $this->cms->resolvePublishState($data['status'], $data['published_at'] ?? null, $post->published_at);
        $post->update([
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $this->cms->sanitize($data['content'] ?? null),
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'author_name' => $data['author_name'] ?? null,
            'tags' => $this->cms->normalizeTags($data['tags'] ?? null),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'status' => $state['status'],
            'published_at' => $state['published_at'],
            'featured' => $request->boolean('featured'),
        ]);
        $this->snapshotPost($post->fresh());
        $this->audit('cms.post_updated', 'Artikel '.$post->slug.' diperbarui.');

        return back()->with('success', 'Artikel diperbarui.');
    }

    public function postDestroy(SaasCmsPost $post)
    {
        $post->revisions()->delete();
        $post->delete();

        return back()->with('success', 'Artikel dihapus.');
    }

    public function postRevisionRestore(SaasCmsPost $post, SaasCmsPostRevision $revision)
    {
        abort_unless((int) $revision->post_id === (int) $post->getKey(), 404);
        $post->update([
            'category_id' => $revision->category_id,
            'title' => $revision->title,
            'excerpt' => $revision->excerpt,
            'content' => $this->cms->sanitize($revision->content),
            'cover_image_url' => $revision->cover_image_url,
            'author_name' => $revision->author_name,
            'tags' => $revision->tags,
            'meta_title' => $revision->meta_title,
            'meta_description' => $revision->meta_description,
            'featured' => (bool) $revision->featured,
        ]);
        $this->snapshotPost($post->fresh());
        $this->audit('cms.post_revision_restored', 'Revisi #'.$revision->getKey().' artikel '.$post->slug.' dipulihkan.');

        return back()->with('success', 'Revisi #'.$revision->getKey().' dipulihkan ke artikel '.$post->slug.'.');
    }

    private function snapshotPost(SaasCmsPost $post): SaasCmsPostRevision
    {
        return SaasCmsPostRevision::create([
            'post_id' => $post->getKey(),
            'category_id' => $post->category_id,
            'slug' => $post->slug,
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'content' => $post->content,
            'cover_image_url' => $post->cover_image_url,
            'author_name' => $post->author_name,
            'tags' => $post->tags,
            'meta_title' => $post->meta_title,
            'meta_description' => $post->meta_description,
            'status' => $post->status,
            'published_at' => $post->published_at,
            'featured' => (bool) $post->featured,
            'views' => (int) $post->views,
            'changed_by_saas_user_id' => Auth::guard('saas')->id(),
        ]);
    }

    private function validatePost(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:190',
            'slug' => 'nullable|string|max:190',
            'category_id' => 'nullable|exists:central.saas_cms_categories,id',
            'excerpt' => 'nullable|string|max:2000',
            'content' => 'nullable|string|max:100000',
            'cover_image_url' => 'nullable|string|max:500',
            'author_name' => 'nullable|string|max:120',
            'tags' => 'nullable|string|max:1000',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published,scheduled',
            'published_at' => 'nullable|date',
        ], [], ['slug' => 'Alamat URL']);
    }

    // ── FAQ ──────────────────────────────────────────────────────────────────

    public function faqStore(Request $request)
    {
        $data = $request->validate([
            'category' => 'nullable|string|max:80',
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:10000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        SaasCmsFaq::create($data + ['sort_order' => (int) ($data['sort_order'] ?? 0), 'active' => $request->boolean('active', true)]);
        $this->audit('cms.faq_created', 'FAQ dibuat.');

        return back()->with('success', 'FAQ ditambahkan.');
    }

    public function faqUpdate(Request $request, SaasCmsFaq $faq)
    {
        $data = $request->validate([
            'category' => 'nullable|string|max:80',
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:10000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $faq->update([
            'category' => $data['category'] ?? null, 'question' => $data['question'], 'answer' => $data['answer'],
            'sort_order' => (int) ($data['sort_order'] ?? 0), 'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'FAQ diperbarui.');
    }

    public function faqDestroy(SaasCmsFaq $faq)
    {
        $faq->delete();

        return back()->with('success', 'FAQ dihapus.');
    }

    // ── Testimonials ─────────────────────────────────────────────────────────

    public function testimonialStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'role' => 'nullable|string|max:120',
            'company' => 'nullable|string|max:150',
            'quote' => 'required|string|max:2000',
            'avatar_url' => 'nullable|string|max:500',
            'rating' => 'nullable|integer|min:1|max:5',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        SaasCmsTestimonial::create([
            'name' => $data['name'], 'role' => $data['role'] ?? null, 'company' => $data['company'] ?? null,
            'quote' => $data['quote'], 'avatar_url' => $data['avatar_url'] ?? null,
            'rating' => (int) ($data['rating'] ?? 5), 'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => $request->boolean('active', true),
        ]);
        $this->audit('cms.testimonial_created', 'Testimonial dibuat.');

        return back()->with('success', 'Testimonial ditambahkan.');
    }

    public function testimonialUpdate(Request $request, SaasCmsTestimonial $testimonial)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'role' => 'nullable|string|max:120',
            'company' => 'nullable|string|max:150',
            'quote' => 'required|string|max:2000',
            'avatar_url' => 'nullable|string|max:500',
            'rating' => 'nullable|integer|min:1|max:5',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $testimonial->update([
            'name' => $data['name'], 'role' => $data['role'] ?? null, 'company' => $data['company'] ?? null,
            'quote' => $data['quote'], 'avatar_url' => $data['avatar_url'] ?? null,
            'rating' => (int) ($data['rating'] ?? 5), 'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => $request->boolean('active'),
        ]);

        return back()->with('success', 'Testimonial diperbarui.');
    }

    public function testimonialDestroy(SaasCmsTestimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', 'Testimonial dihapus.');
    }

    // ── Menus ────────────────────────────────────────────────────────────────

    public function menuStore(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|string|max:80|regex:/^[a-z0-9_-]+$/|unique:central.saas_cms_menus,key',
            'name' => 'required|string|max:120',
        ]);
        SaasCmsMenu::create(['key' => strtolower($data['key']), 'name' => $data['name'], 'active' => $request->boolean('active', true)]);
        $this->audit('cms.menu_created', 'Menu '.$data['key'].' dibuat.');

        return back()->with('success', 'Menu dibuat.');
    }

    public function menuUpdate(Request $request, SaasCmsMenu $menu)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        $menu->update(['name' => $data['name'], 'active' => $request->boolean('active')]);

        return back()->with('success', 'Menu diperbarui.');
    }

    public function menuDestroy(SaasCmsMenu $menu)
    {
        $menu->delete();

        return back()->with('success', 'Menu dihapus.');
    }

    public function menuItemStore(Request $request)
    {
        $data = $request->validate([
            'menu_id' => 'required|exists:central.saas_cms_menus,id',
            'parent_id' => 'nullable|exists:central.saas_cms_menu_items,id',
            'label' => 'required|string|max:120',
            'url' => ['required', 'string', 'max:500', function ($attr, $value, $fail) {
                if (! str_starts_with($value, '/') && ! preg_match('#^https?://#i', $value)) {
                    $fail('URL menu harus relatif (/...) atau http(s)://.');
                }
            }],
            'sort_order' => 'nullable|integer|min:0',
            'target' => 'nullable|in:_self,_blank',
        ]);
        if (! empty($data['parent_id'])) {
            $parent = SaasCmsMenuItem::find($data['parent_id']);
            if (! $parent || (int) $parent->menu_id !== (int) $data['menu_id']) {
                return back()->withErrors(['parent_id' => 'Parent harus berada di menu yang sama.']);
            }
        }
        SaasCmsMenuItem::create([
            'menu_id' => $data['menu_id'], 'parent_id' => $data['parent_id'] ?? null,
            'label' => $data['label'], 'url' => $data['url'],
            'sort_order' => (int) ($data['sort_order'] ?? 0), 'target' => $data['target'] ?? '_self',
            'active' => $request->boolean('active', true),
        ]);
        $this->audit('cms.menu_item_created', 'Item menu '.$data['label'].' dibuat.');

        return back()->with('success', 'Item menu ditambahkan.');
    }

    public function menuItemDestroy(SaasCmsMenuItem $item)
    {
        SaasCmsMenuItem::where('parent_id', $item->getKey())->update(['parent_id' => null]);
        $item->delete();

        return back()->with('success', 'Item menu dihapus.');
    }

    // ── Media library ────────────────────────────────────────────────────────

    public function mediaStore(Request $request)
    {
        $data = $request->validate([
            'file' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf',
            'url' => 'nullable|string|max:500|required_without:file',
            'alt' => 'nullable|string|max:255',
        ]);
        $url = $data['url'] ?? null;
        $filename = basename((string) parse_url((string) $url, PHP_URL_PATH)) ?: 'asset';
        $mime = null;
        $size = 0;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $mime = (string) $file->getMimeType();
            $size = (int) $file->getSize();
            $ext = match ($mime) {
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
                default => null,
            };
            if (! $ext) {
                return back()->withErrors(['file' => 'Tipe file tidak diizinkan.']);
            }
            $filename = 'cms-'.Str::random(20).'.'.$ext;
            $dir = public_path('cms-media');
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file->move($dir, $filename);
            $url = '/cms-media/'.$filename;
        }
        SaasCmsMedia::create([
            'filename' => $filename, 'url' => $url, 'mime' => $mime, 'size' => $size,
            'alt' => $data['alt'] ?? null, 'uploaded_by_saas_user_id' => Auth::guard('saas')->id(),
        ]);
        $this->audit('cms.media_created', 'Media '.$filename.' ditambahkan.');

        return back()->with('success', 'Media ditambahkan.');
    }

    public function mediaDestroy(SaasCmsMedia $medium)
    {
        if (str_starts_with((string) $medium->url, '/cms-media/')) {
            $path = public_path(ltrim($medium->url, '/'));
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $medium->delete();

        return back()->with('success', 'Media dihapus.');
    }

    // ── Settings ─────────────────────────────────────────────────────────────

    public function settingsUpdate(Request $request)
    {
        $data = $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string|max:5000',
        ]);
        foreach ($data['settings'] as $key => $value) {
            if (! preg_match('/^[a-z0-9_]{1,100}$/', (string) $key)) {
                continue;
            }
            SaasCmsSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->audit('cms.settings_updated', 'Pengaturan CMS diperbarui.');

        return back()->with('success', 'Pengaturan CMS disimpan.');
    }

    // ── Banners & leads ──────────────────────────────────────────────────────

    public function bannerStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'subtitle' => 'nullable|string|max:255',
            'image_url' => 'nullable|string|max:500',
            'link_url' => 'nullable|string|max:500',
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
            'image_url' => 'nullable|string|max:500',
            'link_url' => 'nullable|string|max:500',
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
        $data = $request->validate([
            'status' => 'required|in:new,contacted,qualified,won,lost',
            'notes' => 'nullable|string|max:5000',
            'assigned_to_saas_user_id' => 'nullable|exists:central.saas_users,id',
        ]);
        $lead->update([
            'status' => $data['status'],
            'notes' => $data['notes'] ?? $lead->notes,
            'assigned_to_saas_user_id' => $data['assigned_to_saas_user_id'] ?? null,
            'contacted_at' => $data['status'] !== 'new' ? ($lead->contacted_at ?? now()) : null,
        ]);

        return back()->with('success', 'Lead diperbarui.');
    }

    public function leadExport()
    {
        $filename = 'leads-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $safe = fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v;
            fputcsv($out, [
                'created_at', 'name', 'email', 'phone', 'company', 'source', 'status', 'message', 'notes', 'contacted_at',
                'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'referrer', 'landing_page', 'visitor_id',
            ]);
            foreach (SaasLead::orderBy('id')->cursor() as $l) {
                fputcsv($out, array_map($safe, [
                    $l->created_at?->toDateTimeString(), $l->name, $l->email, $l->phone, $l->company,
                    $l->source, $l->status, $l->message, $l->notes, $l->contacted_at?->toDateTimeString(),
                    $l->utm_source, $l->utm_medium, $l->utm_campaign, $l->utm_term, $l->utm_content,
                    $l->referrer, $l->landing_page, $l->visitor_id,
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
