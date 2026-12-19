<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Saas\PlanAddon;
use App\Models\Saas\Product;
use App\Models\Saas\ProductDomainBlueprint;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\SaasCmsBanner;
use App\Models\Saas\SaasCmsFaq;
use App\Models\Saas\SaasCmsMenu;
use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasCmsPost;
use App\Models\Saas\SaasCmsSetting;
use App\Models\Saas\SaasCmsTestimonial;
use App\Models\Saas\SaasLead;
use App\Services\Saas\LandingAnalyticsService;
use App\Services\Saas\LandingAssetService;
use App\Services\Saas\LandingContentService;
use App\Services\Saas\LandingFormService;
use App\Services\Saas\ProductBlueprintService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantPlanService;
use App\Services\Saas\WhiteLabelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Public SAAS CORE website.
 *
 * Konten marketing berasal dari CMS (saas_cms_*) dan katalog produk; harga,
 * kuota, siklus billing, dan add-on berasal dari katalog billing otoritatif
 * (product_plans / plan_addons). View tidak pernah menentukan harga sendiri.
 */
class SaasLandingController extends Controller
{
    public function __construct(
        private ProductRegistryService $registry,
        private ProductBlueprintService $blueprints,
        private LandingContentService $landingContent,
        private LandingAnalyticsService $analytics,
        private WhiteLabelService $whiteLabel,
        private LandingAssetService $landingAssets,
        private LandingFormService $landingForm,
        private \App\Services\Saas\LandingSectionLayoutService $sectionLayout,
    ) {}

    private function landingEnabled(): bool
    {
        try {
            return SaasCmsSetting::where('key', 'saas_landing_enabled')->value('value') === '1';
        } catch (\Throwable) {
            // Instalasi/test yang belum menjalankan migrasi SaaS Core tetap memakai landing lama.
            return false;
        }
    }

    public function home(Request $request, TenantPlanService $plans)
    {
        if (auth()->check()) {
            return redirect('/app');
        }

        if (! $this->landingEnabled()) {
            return view('marketing');
        }

        return $this->render($request, $plans, null, 'pos-retail', 'home');
    }

    public function products(Request $request, TenantPlanService $plans)
    {
        return $this->render($request, $plans, null, 'pos-retail', 'products');
    }

    public function product(Request $request, TenantPlanService $plans, string $slug)
    {
        $product = Product::where('slug', $slug)
            ->whereIn('status', ['published', 'active'])
            ->where(fn ($q) => $q->where('is_tenant_product', true)->orWhere('is_platform', true))
            ->first();
        abort_if(! $product, 404);

        return $this->render($request, $plans, $product, $product->slug, 'product');
    }

    public function page(Request $request, TenantPlanService $plans, ?string $slug = null)
    {
        $slug = strtolower(trim((string) $slug));
        abort_unless(in_array($slug, ['fitur', 'solusi', 'tentang', 'kontak'], true), 404);

        $cmsPage = SaasCmsPage::where('slug', $slug)
            ->whereIn('status', ['published', 'scheduled'])
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->first();

        return $this->render(
            $request,
            $plans,
            null,
            'pos-retail',
            $slug === 'kontak' ? 'contact' : 'content',
            $cmsPage,
            ['page_slug' => $slug]
        );
    }

    public function pricing(Request $request, TenantPlanService $plans, ?string $product = null)
    {
        $this->registry->ensureDefaults();

        $products = $this->tenantProducts();
        $requested = $product ? strtolower(trim($product)) : null;
        if ($requested !== null) {
            $selected = $products->firstWhere('slug', $requested);
            abort_if(! $selected, 404);
        } else {
            $selected = $products->firstWhere('slug', 'pos-retail') ?? $products->first();
        }

        return $this->render($request, $plans, $selected, $selected?->slug ?? 'pos-retail', 'pricing');
    }

    /**
     * Form kontak publik -> pipeline leads CMS (source website-kontak).
     * Honeypot `website` diisi = sukses palsu tanpa menyimpan (anti-spam).
     */
    public function contactSubmit(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return redirect()->route('saas.page', ['slug' => 'kontak'])
                ->with('success', 'Pesan Anda sudah kami terima. Tim kami akan menghubungi Anda.');
        }

        $contactFields = $this->landingForm->activeFields();
        $rules = [
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'company' => 'nullable|string|max:190',
            'message' => 'nullable|string|max:2000',
            'product_slug' => 'nullable|string|max:60',
        ];
        foreach ($contactFields as $field) {
            $fieldRules = [$field['required'] ? 'required' : 'nullable'];
            if ($field['type'] === 'email') {
                $fieldRules[] = 'email';
                $fieldRules[] = 'max:190';
            } elseif ($field['type'] === 'tel') {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:40';
            } elseif ($field['type'] === 'textarea') {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:2000';
            } elseif ($field['type'] === 'select') {
                $fieldRules[] = \Illuminate\Validation\Rule::in($field['options']);
            } else {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:190';
            }
            $rules[$field['key']] = $fieldRules;
        }
        $data = $request->validate($rules);

        $data['product_slug'] = ! empty($data['product_slug'])
            ? (string) $data['product_slug']
            : null;
        $message = trim((string) ($data['message'] ?? ''));
        $customLines = [];
        foreach ($contactFields as $field) {
            $value = $data[$field['key']] ?? null;
            if ($value !== null && trim((string) $value) !== '') {
                $customLines[] = $field['label'].': '.trim((string) $value);
            }
        }
        if ($customLines !== []) {
            $message = trim($message."\n\nData form:\n".implode("\n", $customLines));
        }
        if (! empty($data['product_slug'])) {
            $message = trim($message."\n\nProduk diminati: ".$data['product_slug']);
        }

        $attribution = $this->analytics->attribution($request);
        $lead = SaasLead::create(array_merge([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'message' => $message !== '' ? $message : null,
            'source' => 'website-kontak',
            'status' => 'new',
        ], $attribution));
        $this->analytics->recordLeadSubmit($lead, $request, 'contact');

        return redirect()->route('saas.page', ['slug' => 'kontak'])
            ->with('success', 'Pesan Anda sudah kami terima. Tim kami akan menghubungi Anda.');
    }

    /** Form newsletter footer -> pipeline leads CMS (source website-newsletter). */
    public function newsletterSubscribe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
        ]);

        $email = strtolower(trim($data['email']));
        if (! SaasLead::where('email', $email)->where('source', 'website-newsletter')->exists()) {
            $lead = SaasLead::create(array_merge([
                'name' => 'Subscriber Newsletter',
                'email' => $email,
                'message' => 'Berlangganan newsletter dari website SAAS CORE.',
                'source' => 'website-newsletter',
                'status' => 'new',
            ], $this->analytics->attribution($request)));
            $this->analytics->recordLeadSubmit($lead, $request, 'newsletter');
        }

        return redirect()->to(route('home').'#newsletter')
            ->with('newsletter_success', 'Terima kasih, email Anda sudah terdaftar untuk info terbaru SAAS CORE.');
    }

    public function insightIndex(Request $request)
    {
        abort_unless($this->landingEnabled(), 404);
        $this->registry->ensureDefaults();

        $query = SaasCmsPost::published()->with('category')->latest('published_at')->latest('id');
        if ($category = trim((string) $request->query('category', ''))) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category)->where('active', true));
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->where('title', 'like', '%'.$q.'%')
                ->orWhere('excerpt', 'like', '%'.$q.'%'));
        }
        $posts = $query->paginate(9)->withQueryString();
        $product = null;
        $productSlug = 'pos-retail';
        [$settings, $landingBrand] = $this->resolveSite($request, $this->settings());
        $cmsContent = $this->landingContent->resolve($settings, $landingBrand['resolve_name']);
        $landing = $this->copyFromContent($cmsContent);
        $mainMenuItems = $this->mainMenuItems();
        $footerMenuItems = $this->footerMenuItems();
        $this->analytics->recordPageView($request, $request->path());

        return view('saas-insights', compact('posts', 'settings', 'landing', 'mainMenuItems', 'footerMenuItems', 'landingBrand'));
    }

    public function insightShow(Request $request, string $slug)
    {
        abort_unless($this->landingEnabled(), 404);
        $this->registry->ensureDefaults();

        $post = SaasCmsPost::published()->with('category')->where('slug', $slug)->firstOrFail();
        $post->increment('views');
        $related = SaasCmsPost::published()
            ->where('id', '!=', $post->getKey())
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->latest('published_at')->limit(3)->get();
        [$settings, $landingBrand] = $this->resolveSite($request, $this->settings());
        $cmsContent = $this->landingContent->resolve($settings, $landingBrand['resolve_name']);
        $landing = $this->copyFromContent($cmsContent);
        $mainMenuItems = $this->mainMenuItems();
        $footerMenuItems = $this->footerMenuItems();
        $this->analytics->recordPageView($request, $request->path());
        $articleSchema = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->meta_description ?: ($post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->content), 150)),
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => $post->author_name ?: ($settings['site_name'] ?? 'SAAS CORE')],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return view('saas-insight', compact('post', 'related', 'settings', 'landing', 'mainMenuItems', 'footerMenuItems', 'articleSchema', 'landingBrand'));
    }

    /** @return Collection<int, Product> */
    private function tenantProducts(): Collection
    {
        return Product::where('is_tenant_product', true)
            ->whereIn('status', ['published', 'active'])
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /** @return Collection<int, Product> */
    private function showcaseProducts(): Collection
    {
        return Product::whereIn('status', ['published', 'active'])
            ->where(fn ($q) => $q->where('is_tenant_product', true)->orWhere('is_platform', true))
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /** @return array<string,string> */
    private function settings(): array
    {
        return SaasCmsSetting::pluck('value', 'key')->all();
    }

    /** @return array<string,string> */
    private function landingCopy(array $settings): array
    {
        return $this->copyFromContent($this->landingContent->resolve($settings));
    }

    /**
     * @param  array<string,mixed>  $cmsContent
     * @return array<string,string>
     */
    private function copyFromContent(array $cmsContent): array
    {
        $v = $cmsContent['values'];

        return [
            'badge' => $v['landing_badge'],
            'title' => $v['landing_title'],
            'subtitle' => $v['landing_subtitle'],
            'cta_primary' => $v['landing_cta_primary'],
            'cta_secondary' => $v['landing_cta_secondary'],
            'pricing_title' => $v['pricing_title'],
            'pricing_subtitle' => $v['pricing_subtitle'],
        ];
    }

    private function mainMenuItems(): Collection
    {
        $menu = SaasCmsMenu::where('key', 'main')->where('active', true)->first();

        return $menu
            ? $menu->items()->where('active', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->limit(12)->get()
            : collect();
    }

    private function footerMenuItems(): Collection
    {
        $menu = SaasCmsMenu::where('key', 'footer')->where('active', true)->first();

        return $menu
            ? $menu->items()->where('active', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->limit(12)->get()
            : collect();
    }

    /**
     * @param  array<string,mixed>  $context
     */
    private function render(
        Request $request,
        TenantPlanService $plans,
        ?Product $selectedProduct,
        string $productSlug,
        string $mode = 'home',
        ?SaasCmsPage $cmsPage = null,
        array $context = []
    ) {
        $this->registry->ensureDefaults();
        $plans->ensureDefaults();

        $settings = $this->settings();
        [$settings, $landingBrand] = $this->resolveSite($request, $settings);
        $cmsContent = $this->landingContent->resolve($settings, $landingBrand['resolve_name']);
        $landing = $this->copyFromContent($cmsContent);
        $landingTemplate = $cmsContent['template'];
        $cmsVals = $cmsContent['values'];
        $assets = $this->landingAssets->resolve($settings);
        $landingCss = $assets['css'];
        $landingJs = $assets['js'];
        $landingJsEnabled = $assets['js_enabled'];
        $contactFields = $this->landingForm->activeFields($settings);
        $landingSectionLayout = $this->sectionLayout->layout($settings);
        $this->analytics->recordPageView($request, $request->path());

        $products = $this->tenantProducts();
        $showcaseProducts = $this->showcaseProducts();

        if (! $selectedProduct) {
            $selectedProduct = $products->firstWhere('slug', $productSlug) ?? $products->first();
        }
        if ($selectedProduct) {
            $productSlug = $selectedProduct->slug;
        }

        $productPlans = ProductPlan::where('product_slug', $productSlug)
            ->where('active', true)
            ->orderBy('sort_order')->orderBy('price_monthly')->get();

        $levelMap = $cmsContent['plan_levels'];
        $featureLabels = [
            'laporan-dasar' => 'Laporan penjualan dasar',
            'kasir' => 'Transaksi kasir & multi-payment',
            'inventory-dasar' => 'Manajemen produk & stok',
            'inventory-lengkap' => 'Inventory & purchasing lengkap',
            'multi-cabang' => 'Multi-cabang & hak akses',
            'api' => 'Integrasi API',
            'white-label' => 'CMS & white-label',
            'priority-support' => 'Prioritas dukungan',
        ];

        $cards = $productPlans->map(function (ProductPlan $p) use ($levelMap, $featureLabels) {
            $meta = $levelMap[$p->slug] ?? [
                'level' => strtoupper(str_replace(['-', '_'], ' ', (string) $p->slug)),
                'tag' => 'Paket aplikasi',
            ];
            $labels = collect($p->features ?? [])
                ->filter(fn ($f) => is_string($f) && trim($f) !== '')
                ->map(fn ($f) => $featureLabels[$f] ?? ucfirst(str_replace(['-', '_'], ' ', $f)))
                ->values()->all();

            return [
                'slug' => $p->slug,
                'name' => $p->name,
                'level' => $meta['level'],
                'tag' => $meta['tag'],
                'desc' => $p->description ?: '',
                'features' => $labels,
                'monthly' => (int) $p->price_monthly,
                'quarterly' => (int) $p->price_quarterly,
                'yearly' => (int) $p->price_yearly,
                'extra_outlet_price_monthly' => (int) $p->extra_outlet_price_monthly,
                'included_outlets' => (int) $p->included_outlets,
                'max_users_per_outlet' => $p->max_users_per_outlet,
                'max_storage_mb' => $p->max_storage_mb,
                'api_quota_monthly' => $p->api_quota_monthly,
                'max_transactions_monthly' => $p->max_transactions_monthly,
                'trial_days' => (int) $p->trial_days,
                'grace_days' => (int) $p->grace_days,
                'enterprise' => false,
            ];
        })->values()->all();

        if (! collect($cards)->contains('slug', 'enterprise')) {
            $enterpriseFeatures = $cmsContent['enterprise_features'];
            if ($enterpriseFeatures === []) {
                $enterpriseFeatures = [
                    'Seluruh aplikasi yang tersedia di SAAS CORE',
                    'Database independen setiap aplikasi & tenant',
                    'Konfigurasi dan branding khusus',
                    'Integrasi khusus dan SLA sesuai kontrak',
                    'Dukungan implementasi serta backup terkelola',
                ];
            }
            $cards[] = [
                'slug' => 'enterprise',
                'name' => $cmsVals['enterprise_title'],
                'level' => $cmsVals['enterprise_title'],
                'tag' => $cmsVals['enterprise_tag'],
                'desc' => $cmsVals['enterprise_description'],
                'features' => $enterpriseFeatures,
                'monthly' => null, 'quarterly' => null, 'yearly' => null,
                'extra_outlet_price_monthly' => null, 'included_outlets' => null,
                'max_users_per_outlet' => null, 'max_storage_mb' => null,
                'api_quota_monthly' => null, 'max_transactions_monthly' => null,
                'trial_days' => null, 'grace_days' => null, 'enterprise' => true,
            ];
        }

        $addonQuery = PlanAddon::where('active', true);
        if (collect((new PlanAddon)->getFillable())->contains('product_slug')) {
            $addonQuery->where(fn ($q) => $q->whereNull('product_slug')->orWhere('product_slug', $productSlug));
        }
        $addons = $addonQuery->orderBy('name')->get();

        $faqs = SaasCmsFaq::where('active', true)->orderBy('sort_order')->orderBy('id')->limit(20)->get();
        $testimonials = SaasCmsTestimonial::where('active', true)->orderBy('sort_order')->orderBy('id')->limit(6)->get();
        $banners = SaasCmsBanner::where('active', true)->orderBy('position')->orderBy('id')->limit(3)->get();
        $posts = SaasCmsPost::published()->with('category')->latest('published_at')->limit(3)->get();

        $blueprint = $selectedProduct ? $this->blueprints->blueprintFor($selectedProduct) : null;
        $featureGroups = collect();
        if ($blueprint && $blueprint->features->isNotEmpty()) {
            $featureGroups = $blueprint->features
                ->groupBy('module_key')
                ->map(fn ($items, $key) => [
                    'key' => (string) $key,
                    'name' => (string) ($items->first()->module_name ?: ucfirst(str_replace('_', ' ', (string) $key))),
                    'features' => $items->take(4)->pluck('feature_name')->values()->all(),
                    'total' => $items->count(),
                ])
                ->values();
        }

        $mainMenuItems = $this->mainMenuItems();
        $footerMenuItems = $this->footerMenuItems();
        $productNames = $products->pluck('name', 'slug')->all();
        $pageSlug = $context['page_slug'] ?? null;

        $siteName = $settings['site_name'] ?? 'SAAS CORE';
        $organizationSchema = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $siteName,
            'url' => route('home'),
            'description' => $landing['subtitle'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $socialLinks = [];
        $rawSocial = trim((string) ($settings['social_links'] ?? ''));
        if ($rawSocial !== '') {
            $decoded = json_decode($rawSocial, true);
            if (is_array($decoded)) {
                foreach ($decoded as $network => $url) {
                    if (is_string($url) && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'))) {
                        $socialLinks[strtolower((string) $network)] = $url;
                    }
                }
            }
        }
        $whatsappRaw = trim((string) ($settings['whatsapp'] ?? ''));
        $whatsappDigits = preg_replace('/\D+/', '', $whatsappRaw) ?? '';

        $view = in_array($landingTemplate, ['minimal', 'bold'], true) ? 'saas-landing-alt' : 'saas-landing';

        return view($view, compact(
            'products', 'showcaseProducts', 'productPlans', 'cards', 'addons', 'faqs',
            'testimonials', 'banners', 'posts', 'settings', 'landing', 'selectedProduct',
            'productSlug', 'productNames', 'blueprint', 'featureGroups', 'mainMenuItems',
            'footerMenuItems', 'mode', 'cmsPage', 'pageSlug', 'organizationSchema',
            'socialLinks', 'whatsappRaw', 'whatsappDigits', 'cmsContent', 'cmsVals', 'landingTemplate', 'landingBrand',
            'landingCss', 'landingJs', 'landingJsEnabled', 'contactFields', 'landingSectionLayout'
        ));
    }

    /**
     * Resolusi brand runtime landing: custom domain terverifikasi milik reseller/tenant
     * menimpa brand default tanpa mengubah data CMS pusat.
     *
     * @param  array<string,string>  $settings
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    private function resolveSite(Request $request, array $settings): array
    {
        $brand = null;
        try {
            $brand = $this->whiteLabel->brandForDomain($request->getHost());
        } catch (\Throwable) {
            $brand = null;
        }

        $default = [
            'source' => 'default',
            'is_custom' => false,
            'resolve_name' => null,
            'name' => ($settings['site_name'] ?? '') ?: 'SAAS CORE',
            'tagline' => $settings['tagline'] ?? '',
            'logo_url' => null,
            'favicon_url' => null,
            'primary_color' => '#1668e8',
            'secondary_color' => '#0b2559',
            'accent_color' => '#2f7cf6',
            'hide_platform_branding' => false,
            'custom_domain' => null,
        ];
        if (! is_array($brand) || empty($brand['brand_name'])) {
            return [$settings, $default];
        }

        $name = trim((string) $brand['brand_name']);
        if ($name === '') {
            return [$settings, $default];
        }
        $settings['site_name'] = $name;
        if (! empty($brand['tagline'])) {
            $settings['tagline'] = (string) $brand['tagline'];
        }
        if (! empty($brand['support_email'])) {
            $settings['contact_email'] = (string) $brand['support_email'];
        }

        return [$settings, [
            'source' => (string) ($brand['source'] ?? 'reseller'),
            'is_custom' => true,
            'resolve_name' => $name,
            'name' => $name,
            'tagline' => (string) ($brand['tagline'] ?? ($settings['tagline'] ?? '')),
            'logo_url' => ! empty($brand['logo_url']) ? (string) $brand['logo_url'] : null,
            'favicon_url' => ! empty($brand['favicon_url']) ? (string) $brand['favicon_url'] : null,
            'primary_color' => $this->safeHex($brand['primary_color'] ?? null, '#1668e8'),
            'secondary_color' => $this->safeHex($brand['secondary_color'] ?? null, '#0b2559'),
            'accent_color' => $this->safeHex($brand['accent_color'] ?? null, '#2f7cf6'),
            'hide_platform_branding' => (bool) ($brand['hide_platform_branding'] ?? false),
            'custom_domain' => ! empty($brand['custom_domain']) ? (string) $brand['custom_domain'] : $request->getHost(),
        ]];
    }

    private function safeHex(mixed $value, string $fallback): string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
    }
}
