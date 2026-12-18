<?php

namespace App\Http\Controllers\Api\Core;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\Tenant;
use App\Services\Saas\CentralAuthService;
use App\Services\Saas\EntitlementService;
use App\Services\Saas\ProductLicenseService;
use App\Services\Saas\ProductRegistryService;
use App\Support\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API Core v1 — kontrak integrasi standar untuk semua produk
 * (POS Retail, POS Resto, dan produk berikutnya).
 */
class CoreApiController extends Controller
{
    public function __construct(
        private ProductRegistryService $products,
        private EntitlementService $entitlements,
        private ProductLicenseService $licenses,
    ) {}

    private function tenant(): Tenant
    {
        return TenantContext::get() ?? request()->attributes->get('tenant');
    }

    public function context(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $user = $request->user();
        $membership = $request->attributes->get('tenant_membership');
        $branchId = $request->attributes->get('tenant_branch_id');
        $requested = $request->header('X-Product');
        $product = null;
        if (is_string($requested) && $requested !== '') {
            $product = Product::where('slug', strtolower(trim($requested)))->first();
        }

        return response()->json([
            'data' => [
                'core_api_version' => config('saas.core_api_version'),
                'tenant' => [
                    'id' => $tenant->getKey(),
                    'slug' => $tenant->slug,
                    'company_name' => $tenant->company_name,
                    'status' => $tenant->status,
                    'subscription_status' => $tenant->subscription_status,
                ],
                'user' => [
                    'id' => $user?->getKey(),
                    'name' => $user?->name,
                    'email' => $user?->email,
                    'role' => $user?->role,
                    'global_user_id' => $request->attributes->get('tenant_global_user')?->getKey(),
                    'membership_role' => $membership?->role,
                ],
                'branch_id' => $branchId,
                'product' => $product ? [
                    'id' => $product->getKey(),
                    'slug' => $product->slug,
                    'version' => $product->version,
                    'entitled' => $this->entitlements->hasProduct($tenant, $product->slug),
                ] : null,
                'products' => $this->products->entitledProducts($tenant)->map(fn (Product $p) => [
                    'slug' => $p->slug,
                    'name' => $p->name,
                    'version' => $p->version,
                    'api_base_path' => $p->api_base_path,
                    'app_route' => $p->app_route,
                ])->values(),
            ],
        ]);
    }

    public function productTenants(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $rows = \App\Models\Saas\ProductTenant::with('product')
            ->where('tenant_id', $tenant->getKey())->orderBy('id')->get()
            ->map(fn ($pt) => [
                'id' => $pt->getKey(),
                'product_slug' => $pt->product?->slug,
                'product_name' => $pt->product?->name,
                'slug' => $pt->slug,
                'status' => $pt->status,
                'health_status' => $pt->health_status,
                'database' => $pt->database_name,
                'legacy_shared_company_db' => (bool) ($pt->metadata['legacy_shared_company_db'] ?? false),
                'provisioned_at' => $pt->provisioned_at?->toIso8601String(),
                'last_error' => $pt->last_error,
            ]);

        return response()->json(['data' => $rows]);
    }

    public function provisionProductTenant(Request $request, string $product): JsonResponse
    {
        $tenant = $this->tenant();
        $membership = $request->attributes->get('tenant_membership');
        if (! in_array($membership?->role, ['owner', 'admin'], true)) {
            return response()->json(['message' => 'Hanya owner/admin yang dapat provisioning product tenant.', 'code' => 'FORBIDDEN'], 403);
        }
        $model = Product::where('slug', strtolower($product))->first();
        if (! $model) {
            return response()->json(['message' => 'Produk tidak ditemukan.', 'code' => 'PRODUCT_NOT_FOUND'], 404);
        }
        if (! $this->entitlements->hasProduct($tenant, $model->slug)) {
            return response()->json(['message' => 'Produk belum diaktifkan/entitled untuk company ini.', 'code' => 'PRODUCT_NOT_ENTITLED'], 403);
        }
        $pt = app(\App\Services\Saas\ProductTenantProvisioner::class)->create($tenant, $model);

        return response()->json(['data' => [
            'id' => $pt->getKey(), 'slug' => $pt->slug, 'product' => $model->slug,
            'status' => $pt->fresh()->status, 'database' => $pt->database_name,
        ]], 202);
    }

    public function ingestEvent(Request $request, \App\Services\Saas\EventBusService $events): JsonResponse
    {
        $raw = $request->getContent();
        $signature = (string) $request->header('X-Core-Signature', '');
        if ($signature === '' || ! $events->verify($raw, $signature)) {
            return response()->json(['message' => 'Signature event tidak valid.', 'code' => 'EVENT_SIGNATURE_INVALID'], 401);
        }
        $body = $request->json()->all();
        $eventType = (string) ($body['event_type'] ?? $body['type'] ?? '');
        if (! in_array($eventType, \App\Services\Saas\EventBusService::SUPPORTED_EVENTS, true)) {
            return response()->json(['message' => 'Event type tidak didukung.', 'code' => 'EVENT_UNSUPPORTED'], 422);
        }
        $payload = is_array($body['data'] ?? null) ? $body['data'] : (is_array($body['payload'] ?? null) ? $body['payload'] : $body);
        $tenant = $this->tenant();
        $slug = $request->attributes->get('tenant_product') ?? $request->header('X-Product');
        $product = $slug ? Product::where('slug', strtolower((string) $slug))->first() : null;
        $pt = $product ? \App\Models\Saas\ProductTenant::where('tenant_id', $tenant->getKey())->where('product_id', $product->getKey())->first() : null;
        $result = $events->ingest($eventType, $payload, [
            'company_tenant_id' => $tenant->getKey(),
            'product_tenant_id' => $pt?->getKey(),
            'product_id' => $product?->getKey(),
        ], $body['event_id'] ?? null, $request->header('X-Correlation-Id'));
        $inbox = $result['inbox'];

        return response()->json(['data' => [
            'event_id' => $inbox->event_id, 'duplicate' => $result['duplicate'],
            'status' => $inbox->status, 'inbox_id' => $inbox->getKey(),
        ]], $result['duplicate'] ? 200 : 202);
    }

    public function plans(): JsonResponse
    {
        $plans = \App\Models\Saas\Plan::where('active', true)->orderBy('price_monthly')->get();

        return response()->json([
            'data' => $plans->map(fn ($p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'description' => $p->description,
                'price_monthly' => (int) $p->price_monthly,
                'price_quarterly' => (int) $p->price_quarterly,
                'price_yearly' => (int) $p->price_yearly,
                'trial_days' => (int) $p->trial_days,
                'max_outlets' => (int) $p->max_outlets,
                'max_users' => (int) $p->max_users,
                'max_products' => $p->max_products === null ? null : (int) $p->max_products,
                'max_storage_mb' => $p->max_storage_mb === null ? null : (int) $p->max_storage_mb,
                'max_transactions_monthly' => $p->max_transactions_monthly === null ? null : (int) $p->max_transactions_monthly,
                'api_quota_monthly' => $p->api_quota_monthly === null ? null : (int) $p->api_quota_monthly,
            ])->values(),
        ]);
    }

    public function cmsPage(string $slug): JsonResponse
    {
        $page = \App\Models\Saas\SaasCmsPage::where('slug', $slug)->where('status', 'published')->first();
        if (! $page || ($page->published_at && $page->published_at->isFuture())) {
            return response()->json(['message' => 'Halaman tidak ditemukan.', 'code' => 'PAGE_NOT_FOUND'], 404);
        }

        return response()->json(['data' => [
            'slug' => $page->slug, 'title' => $page->title, 'content' => $page->content,
            'meta_title' => $page->meta_title, 'meta_description' => $page->meta_description,
            'published_at' => $page->published_at?->toIso8601String(),
        ]]);
    }

    public function cmsBanners(): JsonResponse
    {
        return response()->json(['data' => \App\Models\Saas\SaasCmsBanner::where('active', true)
            ->orderBy('position')->orderBy('id')->get(['id', 'title', 'subtitle', 'image_url', 'link_url', 'position'])]);
    }

    public function leadStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'company' => 'nullable|string|max:190',
            'message' => 'nullable|string|max:2000',
            'source' => 'nullable|string|max:60',
        ]);
        $lead = \App\Models\Saas\SaasLead::create($data + ['status' => 'new']);

        return response()->json(['data' => ['id' => $lead->getKey(), 'status' => $lead->status]], 201);
    }

    public function branding(Request $request, string $code): JsonResponse
    {
        $reseller = app(\App\Services\Saas\ResellerService::class)->findByCode($code);
        if (! $reseller || ! $reseller->active) {
            return response()->json(['message' => 'Branding tidak ditemukan.', 'code' => 'BRANDING_NOT_FOUND'], 404);
        }
        $brand = app(\App\Services\Saas\WhiteLabelService::class)->brandForReseller($reseller);
        $payload = app(\App\Services\Saas\WhiteLabelService::class)->publicPayload($brand);
        $payload['reseller_code'] = $reseller->code;
        $payload['brand_name'] = $reseller->brand_name ?: $reseller->name;

        return response()->json(['data' => $payload]);
    }

    public function brandingByDomain(string $domain): JsonResponse
    {
        $whiteLabel = app(\App\Services\Saas\WhiteLabelService::class);
        $brand = $whiteLabel->brandForDomain($domain);
        if (! $brand) {
            return response()->json(['message' => 'Branding domain tidak ditemukan/belum terverifikasi.', 'code' => 'BRANDING_NOT_FOUND'], 404);
        }

        return response()->json(['data' => $whiteLabel->publicPayload($brand)]);
    }

    public function brandingResolve(Request $request): JsonResponse
    {
        $slug = strtolower(trim((string) $request->query('tenant', '')));
        $tenant = $slug !== '' ? \App\Models\Saas\Tenant::where('slug', $slug)->where('status', 'active')->first() : null;
        if (! $tenant) {
            return response()->json(['message' => 'Branding tenant tidak ditemukan.', 'code' => 'BRANDING_NOT_FOUND'], 404);
        }
        $whiteLabel = app(\App\Services\Saas\WhiteLabelService::class);

        return response()->json(['data' => $whiteLabel->publicPayload($whiteLabel->brandForTenant($tenant))]);
    }

    public function domainVerificationFile(string $token)
    {
        $whiteLabel = app(\App\Services\Saas\WhiteLabelService::class);
        $found = $whiteLabel->findByVerificationToken($token);
        if (! $found) {
            abort(404);
        }

        return response('saas-verify='.$found['token'], 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function productBlueprints(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $service = app(\App\Services\Saas\ProductBlueprintService::class);
        $list = $this->products->productsForTenant($tenant)
            ->filter(fn (Product $p) => $p->is_tenant_product && ! $p->is_platform && ! $p->is_related_repository)
            ->map(function (Product $p) use ($service) {
                $blueprint = $service->blueprintFor($p);

                return [
                    'product_slug' => $p->slug,
                    'product_name' => $p->name,
                    'entitled' => (bool) $p->getAttribute('entitled'),
                    'tagline' => $blueprint?->tagline,
                    'readiness' => $service->readiness($p),
                ];
            })->values();

        return response()->json(['data' => $list]);
    }

    public function productBlueprint(Request $request, string $product): JsonResponse
    {
        $tenant = $this->tenant();
        $model = Product::where('slug', strtolower($product))->first();
        if (! $model || ! $model->is_tenant_product || $model->is_platform || $model->is_related_repository) {
            return response()->json(['message' => 'Produk tidak ditemukan.', 'code' => 'PRODUCT_NOT_FOUND'], 404);
        }
        if (! $this->entitlements->hasProduct($tenant, $model->slug)) {
            return response()->json(['message' => 'Produk belum diaktifkan/entitled untuk company ini.', 'code' => 'PRODUCT_NOT_ENTITLED'], 403);
        }
        $payload = app(\App\Services\Saas\ProductBlueprintService::class)->publicPayload($model);
        $payload['entitled'] = true;

        return response()->json(['data' => $payload]);
    }

    public function cmsPosts(Request $request): JsonResponse
    {
        $query = \App\Models\Saas\SaasCmsPost::published()->with('category')->latest('published_at')->latest('id');
        if ($category = trim((string) $request->query('category', ''))) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }
        if ($tag = trim((string) $request->query('tag', ''))) {
            $query->where('tags', 'like', '%'.$tag.'%');
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->where('title', 'like', '%'.$q.'%')
                ->orWhere('excerpt', 'like', '%'.$q.'%')->orWhere('content', 'like', '%'.$q.'%'));
        }
        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));
        $page = $query->paginate($perPage);
        $rows = collect($page->items())->map(fn ($p) => $this->postSummary($p))->values();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function cmsPost(string $slug): JsonResponse
    {
        $post = \App\Models\Saas\SaasCmsPost::published()->with('category')->where('slug', $slug)->first();
        if (! $post) {
            return response()->json(['message' => 'Artikel tidak ditemukan.', 'code' => 'POST_NOT_FOUND'], 404);
        }
        $post->increment('views');
        $data = $this->postSummary($post);
        $data['content'] = $post->content;
        $data['meta_title'] = $post->meta_title;
        $data['meta_description'] = $post->meta_description;
        $data['views'] = (int) $post->fresh()->views;

        return response()->json(['data' => $data]);
    }

    private function postSummary($post): array
    {
        return [
            'slug' => $post->slug,
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'cover_image_url' => $post->cover_image_url,
            'author_name' => $post->author_name,
            'tags' => $post->tags ?? [],
            'featured' => (bool) $post->featured,
            'category' => $post->category ? ['slug' => $post->category->slug, 'name' => $post->category->name] : null,
            'published_at' => $post->published_at?->toIso8601String(),
        ];
    }

    public function cmsCategories(): JsonResponse
    {
        $rows = \App\Models\Saas\SaasCmsCategory::where('active', true)
            ->withCount(['posts as published_posts_count' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn ($c) => [
                'slug' => $c->slug, 'name' => $c->name, 'description' => $c->description,
                'published_posts_count' => (int) $c->published_posts_count,
            ])->values();

        return response()->json(['data' => $rows]);
    }

    public function cmsFaqs(): JsonResponse
    {
        return response()->json(['data' => \App\Models\Saas\SaasCmsFaq::where('active', true)
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'category', 'question', 'answer'])]);
    }

    public function cmsTestimonials(): JsonResponse
    {
        return response()->json(['data' => \App\Models\Saas\SaasCmsTestimonial::where('active', true)
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'role', 'company', 'quote', 'avatar_url', 'rating'])]);
    }

    public function cmsMenu(string $key): JsonResponse
    {
        $menu = \App\Models\Saas\SaasCmsMenu::where('key', strtolower($key))->where('active', true)->first();
        if (! $menu) {
            return response()->json(['message' => 'Menu tidak ditemukan.', 'code' => 'MENU_NOT_FOUND'], 404);
        }
        $items = $menu->items()->where('active', true)->get();
        $tree = $items->whereNull('parent_id')->map(function ($item) use ($items) {
            return [
                'label' => $item->label, 'url' => $item->url, 'target' => $item->target,
                'children' => $items->where('parent_id', $item->getKey())->map(fn ($c) => [
                    'label' => $c->label, 'url' => $c->url, 'target' => $c->target,
                ])->values()->all(),
            ];
        })->values();

        return response()->json(['data' => ['key' => $menu->key, 'name' => $menu->name, 'items' => $tree]]);
    }

    public function cmsSettings(): JsonResponse
    {
        $allowed = ['site_name', 'tagline', 'default_meta_title', 'default_meta_description', 'contact_email', 'whatsapp', 'social_links', 'maintenance_banner'];
        $rows = \App\Models\Saas\SaasCmsSetting::whereIn('key', $allowed)->pluck('value', 'key');

        return response()->json(['data' => $rows]);
    }

    public function cmsSitemap(): JsonResponse
    {
        $pages = \App\Models\Saas\SaasCmsPage::whereIn('status', ['published', 'scheduled'])
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderBy('sort_order')->get(['slug', 'title', 'published_at', 'template']);
        $posts = \App\Models\Saas\SaasCmsPost::published()->latest('published_at')->get(['slug', 'title', 'published_at']);
        $menus = \App\Models\Saas\SaasCmsMenu::where('active', true)->get(['key', 'name']);
        $categories = \App\Models\Saas\SaasCmsCategory::where('active', true)->get(['slug', 'name']);

        return response()->json(['data' => [
            'pages' => $pages->map(fn ($p) => ['slug' => $p->slug, 'title' => $p->title, 'template' => $p->template, 'published_at' => $p->published_at?->toIso8601String()]),
            'posts' => $posts->map(fn ($p) => ['slug' => $p->slug, 'title' => $p->title, 'published_at' => $p->published_at?->toIso8601String()]),
            'menus' => $menus,
            'categories' => $categories,
            'generated_at' => now()->toIso8601String(),
        ]]);
    }

    public function integrationContext(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('api_key_tenant') ?? $this->tenant();
        $key = $request->attributes->get('api_key');
        $products = $this->products->entitledProducts($tenant)->map(fn (Product $p) => [
            'slug' => $p->slug, 'name' => $p->name, 'version' => $p->version,
        ])->values();

        return response()->json(['data' => [
            'tenant' => ['id' => $tenant->getKey(), 'slug' => $tenant->slug, 'company_name' => $tenant->company_name, 'timezone' => $tenant->timezone ?: 'Asia/Jakarta'],
            'api_key' => $key ? ['name' => $key->name, 'prefix' => $key->key_prefix, 'last_used_at' => $key->last_used_at?->toIso8601String()] : null,
            'products' => $products,
            'branch_count' => \App\Models\Outlet::where('active', true)->count(),
            'core_api_version' => config('saas.core_api_version'),
            'generated_at' => now()->toIso8601String(),
        ]]);
    }

    public function subscription(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $sub = $tenant->activeSubscription()->with('plan')->first();
        $products = $this->products->entitledProducts($tenant)->map(fn (Product $p) => [
            'slug' => $p->slug, 'name' => $p->name, 'version' => $p->version,
            'entitled' => $this->entitlements->hasProduct($tenant, $p->slug),
        ])->values();

        return response()->json(['data' => [
            'tenant' => ['id' => $tenant->getKey(), 'slug' => $tenant->slug, 'status' => $tenant->status],
            'subscription' => $sub ? [
                'id' => $sub->getKey(), 'status' => $sub->status, 'billing_cycle' => $sub->billing_cycle,
                'plan' => $sub->plan ? ['slug' => $sub->plan->slug, 'name' => $sub->plan->name, 'price_monthly' => (int) $sub->plan->price_monthly] : null,
                'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
                'current_period_ends_at' => $sub->current_period_ends_at?->toIso8601String(),
                'grace_ends_at' => $sub->grace_ends_at?->toIso8601String(),
                'auto_renew' => (bool) $sub->auto_renew,
            ] : null,
            'products' => $products,
        ]]);
    }

    public function branches(Request $request): JsonResponse
    {
        $allowed = $request->user()?->getAccessibleOutletIds() ?? [];
        $query = \App\Models\Outlet::where('active', true);
        if (! $request->user()?->isSuperAdmin()) {
            $query->whereIn('id', $allowed ?: [0]);
        }
        $rows = $query->orderBy('name')->get()->map(fn ($o) => [
            'id' => $o->getKey(), 'name' => $o->name, 'code' => $o->code,
            'address' => $o->address, 'phone' => $o->phone,
            'province' => $o->province, 'city' => $o->city, 'district' => $o->district,
            'postal_code' => $o->postal_code, 'timezone' => $o->timezone ?: 'Asia/Jakarta',
            'active' => (bool) $o->active,
        ])->values();

        return response()->json(['data' => $rows]);
    }

    public function warehouses(Request $request): JsonResponse
    {
        $allowed = $request->user()?->getAccessibleOutletIds() ?? [];
        $query = \App\Models\Warehouse::with('outlet')->where('active', true);
        if (! $request->user()?->isSuperAdmin()) {
            $query->whereIn('outlet_id', $allowed ?: [0]);
        }
        if ($branchId = $request->header('X-Branch-Id')) {
            $query->where('outlet_id', (int) $branchId);
        }
        $rows = $query->orderBy('name')->get()->map(fn ($w) => [
            'id' => $w->getKey(), 'outlet_id' => $w->outlet_id, 'outlet_name' => $w->outlet?->name,
            'name' => $w->name, 'code' => $w->code, 'type' => $w->type,
            'address' => $w->address, 'location_notes' => $w->location_notes, 'active' => (bool) $w->active,
        ])->values();

        return response()->json(['data' => $rows]);
    }

    public function users(Request $request): JsonResponse
    {
        $role = strtolower((string) ($request->attributes->get('tenant_membership')?->role ?? ''));
        if (! in_array($role, ['owner', 'admin', 'manager'], true)) {
            return response()->json(['message' => 'Hanya owner/admin/manager yang dapat membaca daftar pengguna.', 'code' => 'FORBIDDEN'], 403);
        }
        $tenant = $this->tenant();
        $rows = \App\Models\User::orderBy('name')->get(['id', 'name', 'email', 'role', 'active'])->map(fn ($u) => [
            'id' => $u->getKey(), 'name' => $u->name, 'email' => $u->email,
            'role' => $u->role, 'active' => (bool) $u->active,
        ])->values();

        return response()->json(['data' => $rows, 'meta' => ['company' => $tenant->company_name]]);
    }

    public function rbacRoles(Request $request): JsonResponse
    {
        $role = strtolower((string) ($request->attributes->get('tenant_membership')?->role ?? ''));
        if (! in_array($role, ['owner', 'admin', 'manager'], true)) {
            return response()->json(['message' => 'Akses RBAC ditolak.', 'code' => 'FORBIDDEN'], 403);
        }
        $roles = \App\Models\Role::with('permissions')->orderBy('name')->get()->map(fn ($r) => [
            'slug' => $r->slug, 'name' => $r->name, 'is_system' => (bool) $r->is_system,
            'permissions' => $r->permissions->pluck('slug')->values()->all(),
        ])->values();
        $industry = app(\App\Services\Saas\TenantRbacService::class)->matrix();

        return response()->json(['data' => [
            'roles' => $roles,
            'industry_templates' => $industry,
        ]]);
    }

    public function inventoryBalances(Request $request): JsonResponse
    {
        $allowed = $request->user()?->getAccessibleOutletIds() ?? [];
        $role = strtolower((string) ($request->attributes->get('tenant_membership')?->role ?? ''));
        if (! in_array($role, ['owner', 'admin', 'manager'], true) && ! $request->user()?->isSuperAdmin()) {
            $allowedFilter = $allowed;
        } else {
            $allowedFilter = null;
        }
        $query = \App\Models\StockBalance::with(['outlet', 'warehouse', 'product']);
        if ($allowedFilter !== null) {
            $query->whereIn('outlet_id', $allowedFilter ?: [0]);
        }
        if ($branch = $request->header('X-Branch-Id')) {
            $query->where('outlet_id', (int) $branch);
        }
        if ($warehouse = $request->query('warehouse_id')) {
            $query->where('warehouse_id', (int) $warehouse);
        }
        if ($product = $request->query('product_id')) {
            $query->where('product_id', (int) $product);
        }
        $rows = $query->orderBy('outlet_id')->orderBy('product_id')->get()->map(fn ($b) => [
            'id' => $b->getKey(), 'outlet_id' => $b->outlet_id, 'outlet_name' => $b->outlet?->name,
            'warehouse_id' => $b->warehouse_id, 'warehouse_name' => $b->warehouse?->name,
            'product_id' => $b->product_id, 'product_name' => $b->product?->name,
            'product_variant_id' => $b->product_variant_id, 'batch_number' => $b->batch_number,
            'expired_date' => $b->expired_date?->toDateString(), 'quantity' => (float) $b->quantity,
        ])->values();

        return response()->json(['data' => $rows]);
    }

    public function inventoryTransfers(Request $request): JsonResponse
    {
        $allowed = array_map('intval', $request->user()?->getAccessibleOutletIds() ?? []);
        $query = \App\Models\StockTransfer::with('stockTransferItems')->latest('id');
        if (! $request->user()?->isSuperAdmin()) {
            $query->where(fn ($w) => $w->whereIn('from_outlet_id', $allowed ?: [0])->orWhereIn('to_outlet_id', $allowed ?: [0]));
        }
        $rows = $query->limit(100)->get()->map(fn ($t) => [
            'id' => $t->getKey(), 'transfer_number' => $t->transfer_number,
            'from_outlet_id' => $t->from_outlet_id, 'to_outlet_id' => $t->to_outlet_id,
            'from_warehouse_id' => $t->from_warehouse_id, 'to_warehouse_id' => $t->to_warehouse_id,
            'status' => $t->status, 'items' => $t->stockTransferItems->map(fn ($i) => [
                'product_id' => $i->product_id, 'quantity' => (float) $i->quantity,
            ])->values()->all(),
        ])->values();

        return response()->json(['data' => $rows]);
    }

    public function financialSummary(Request $request, \App\Services\Saas\FinancialReportService $financial): JsonResponse
    {
        $role = strtolower((string) ($request->attributes->get('tenant_membership')?->role ?? ''));
        if (! in_array($role, ['owner', 'admin', 'manager'], true)) {
            return response()->json(['message' => 'Akses laporan keuangan ditolak.', 'code' => 'FORBIDDEN'], 403);
        }
        $tenant = $this->tenant();
        $from = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: now()->toDateString();
        $currency = strtoupper((string) ($request->query('currency') ?: 'IDR'));
        $allowed = array_map('strval', $request->user()?->getAccessibleOutletIds() ?? []);
        $outlet = $request->query('outlet_id') ?: $request->query('branch_id') ?: null;
        if ($outlet && ! in_array((string) $outlet, $allowed, true)) {
            return response()->json(['message' => 'Outlet di luar scope akses.', 'code' => 'BRANCH_FORBIDDEN'], 403);
        }
        $data = $financial->consolidated($tenant, (string) $from, (string) $to, $currency, $request->integer('product_id') ?: null, $outlet, $allowed);

        return response()->json(['data' => [
            'meta' => $data['meta'], 'totals' => $data['totals'],
            'totals_complete' => $data['totals_complete'], 'rows' => $data['rows'],
        ]]);
    }

    public function reportCatalog(\App\Services\Saas\ReportCatalogService $catalog): JsonResponse
    {
        $rows = $catalog->catalog()->map(fn ($d) => [
            'report_key' => $d->report_key, 'name' => $d->name, 'description' => $d->description,
            'scope' => $d->scope, 'product_slug' => $d->product_slug, 'category' => $d->category,
            'data_source' => $d->data_source, 'permission' => $d->permission, 'filters' => $d->filters,
            'formats' => $d->formats, 'branch_scope' => $d->branch_scope,
            'tenant_scope' => $d->tenant_scope, 'reconciliation_method' => $d->reconciliation_method,
            'status' => $d->status,
        ])->values();

        return response()->json(['data' => $rows]);
    }

    public function reportMetadata(): JsonResponse
    {
        return response()->json(['data' => [
            'platform_reports' => \App\Services\Saas\ReportCenterService::PLATFORM_REPORTS,
            'company_reports' => \App\Services\Saas\ReportCenterService::COMPANY_REPORTS,
            'formats' => ['html', 'pdf', 'xlsx', 'csv', 'print'],
            'filters' => ['from', 'to', 'currency', 'product_id', 'outlet_id', 'branch_id', 'warehouse_id'],
        ]]);
    }

    public function products(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $list = $this->products->productsForTenant($tenant)->map(fn (Product $p) => [
            'slug' => $p->slug,
            'name' => $p->name,
            'description' => $p->description,
            'category' => $p->category,
            'version' => $p->version,
            'status' => $p->status,
            'api_base_path' => $p->api_base_path,
            'app_route' => $p->app_route,
            'entitled' => (bool) $p->getAttribute('entitled'),
            'entitlement_status' => $p->getAttribute('entitlement_status'),
        ])->values();

        return response()->json(['data' => $list]);
    }

    public function activateProduct(Request $request, string $product): JsonResponse
    {
        $tenant = $this->tenant();
        $membership = $request->attributes->get('tenant_membership');
        if (! in_array($membership?->role, ['owner', 'admin'], true)) {
            return response()->json(['message' => 'Hanya owner/admin tenant yang dapat mengaktifkan produk.', 'code' => 'FORBIDDEN'], 403);
        }
        $model = Product::where('slug', strtolower($product))->first();
        if (! $model) {
            return response()->json(['message' => 'Produk tidak ditemukan.', 'code' => 'PRODUCT_NOT_FOUND'], 404);
        }
        $ent = $this->products->activate($tenant, $model, 'manual');
        app(CentralAuthService::class)->audit(
            $request->attributes->get('tenant_global_user')?->getKey(),
            'tenant.product_activated',
            "Produk {$model->slug} diaktifkan.",
            $request->ip(),
            $tenant->getKey()
        );

        return response()->json([
            'data' => [
                'product' => $model->slug,
                'status' => $ent->status,
                'source' => $ent->source,
                'activated_at' => $ent->activated_at?->toIso8601String(),
            ],
        ]);
    }

    public function deactivateProduct(Request $request, string $product): JsonResponse
    {
        $tenant = $this->tenant();
        $membership = $request->attributes->get('tenant_membership');
        if (! in_array($membership?->role, ['owner', 'admin'], true)) {
            return response()->json(['message' => 'Hanya owner/admin tenant yang dapat menonaktifkan produk.', 'code' => 'FORBIDDEN'], 403);
        }
        $this->products->deactivate($tenant, strtolower($product));

        return response()->json(['data' => ['product' => $product, 'status' => 'disabled']]);
    }

    public function health(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $dbOk = true;
        try {
            DB::connection('tenant')->getPdo();
            $dbOk = DB::connection('tenant')->getSchemaBuilder()->hasTable('orders');
        } catch (\Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'data' => [
                'status' => $dbOk && $tenant->status === 'active' ? 'ok' : 'degraded',
                'core_api_version' => config('saas.core_api_version'),
                'tenant_status' => $tenant->status,
                'subscription_active' => $this->entitlements->subscriptionActive($tenant),
                'database' => $dbOk ? 'ok' : 'error',
                'checked_at' => now()->toIso8601String(),
            ],
        ]);
    }

    public function validateLicense(Request $request): JsonResponse
    {
        $data = $request->validate([
            'license_key' => 'required|string|max:120',
            'device_id' => 'nullable|string|max:190',
            'device_name' => 'nullable|string|max:190',
            'platform' => 'nullable|string|max:80',
        ]);
        $tenant = $this->tenant();
        $slug = $request->attributes->get('tenant_product') ?? $request->header('X-Product');
        $result = $this->licenses->validate($tenant, $slug, $data['license_key']);
        if (! $result['valid']) {
            return response()->json(['data' => $result], 422);
        }
        if (! empty($data['device_id'])) {
            $license = \App\Models\Saas\ProductLicense::find($result['license_id']);
            $device = $this->licenses->activateDevice(
                $license,
                $data['device_id'],
                $data['device_name'] ?? null,
                $data['platform'] ?? null
            );
            $result['device'] = [
                'device_id' => $device->device_id,
                'active' => $device->isActive(),
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            ];
        }

        return response()->json(['data' => $result]);
    }

    private function planService(): \App\Services\Saas\TenantPlanService
    {
        return app(\App\Services\Saas\TenantPlanService::class);
    }

    private function requirePlanManager(Request $request): ?JsonResponse
    {
        $membership = $request->attributes->get('tenant_membership');
        if (! in_array($membership?->role, ['owner', 'admin', 'manager'], true)) {
            return response()->json(['message' => 'Hanya owner/admin/manager yang dapat mengelola langganan aplikasi.', 'code' => 'FORBIDDEN'], 403);
        }

        return null;
    }

    public function productPlans(): JsonResponse
    {
        $plans = $this->planService()->catalog()->map(fn ($p) => [
            'product_slug' => $p->product_slug, 'slug' => $p->slug, 'name' => $p->name,
            'description' => $p->description,
            'price_monthly' => (int) $p->price_monthly, 'price_quarterly' => (int) $p->price_quarterly,
            'price_yearly' => (int) $p->price_yearly,
            'extra_outlet_price_monthly' => (int) $p->extra_outlet_price_monthly,
            'extra_outlet_price_quarterly' => (int) $p->extra_outlet_price_quarterly,
            'extra_outlet_price_yearly' => (int) $p->extra_outlet_price_yearly,
            'included_outlets' => (int) $p->included_outlets,
            'max_users_per_outlet' => $p->max_users_per_outlet,
            'max_devices_per_outlet' => $p->max_devices_per_outlet,
            'max_transactions_monthly' => $p->max_transactions_monthly,
            'max_storage_mb' => $p->max_storage_mb,
            'api_quota_monthly' => $p->api_quota_monthly,
            'trial_days' => (int) $p->trial_days,
            'features' => $p->features ?? [],
        ])->values();

        return response()->json(['data' => $plans]);
    }

    public function productSubscriptions(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        $product = $request->query('product');

        return response()->json(['data' => $this->planService()->usageSummary($tenant, is_string($product) ? $product : null)]);
    }

    public function productPlanQuote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_slug' => 'required|string|max:60',
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'integer',
        ]);
        $quote = $this->planService()->quote(
            $this->tenant(), $data['product_slug'], $data['plan_slug'],
            $data['billing_cycle'] ?? 'monthly', $data['outlet_ids'] ?? null
        );
        unset($quote['plan']);

        return response()->json(['data' => $quote]);
    }

    public function productPlanSubscribe(Request $request): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $data = $request->validate([
            'product_slug' => 'required|string|max:60',
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'integer',
        ]);
        $result = $this->planService()->subscribe(
            $this->tenant(), $data['product_slug'], $data['plan_slug'],
            $data['billing_cycle'] ?? 'monthly', $data['outlet_ids'] ?? null, $request->user()?->getKey()
        );

        return response()->json(['data' => $this->subscriptionPayload($result)], 201);
    }

    public function productPlanChange(Request $request, string $product): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $data = $request->validate([
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'integer',
        ]);
        $result = $this->planService()->changePlan(
            $this->tenant(), $product, $data['plan_slug'],
            $data['billing_cycle'] ?? 'monthly', $data['outlet_ids'] ?? null, $request->user()?->getKey()
        );

        return response()->json(['data' => $this->subscriptionPayload($result)]);
    }

    public function productBranchAdd(Request $request, string $product): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $data = $request->validate(['outlet_id' => 'required|integer|min:1']);
        $result = $this->planService()->addBranch($this->tenant(), $product, (int) $data['outlet_id'], $request->user()?->getKey());

        return response()->json(['data' => [
            'seat' => [
                'id' => $result['seat']->getKey(), 'outlet_id' => (int) $result['seat']->outlet_id,
                'outlet_name' => $result['seat']->outlet_name, 'outlet_code' => $result['seat']->outlet_code,
                'is_included' => (bool) $result['seat']->is_included, 'unit_price' => (int) $result['seat']->unit_price,
                'status' => $result['seat']->status,
            ],
            'created' => $result['created'],
            'invoice' => $result['invoice'] ? ['id' => $result['invoice']->getKey(), 'number' => $result['invoice']->number, 'amount' => (int) $result['invoice']->amount] : null,
        ]], $result['created'] ? 201 : 200);
    }

    public function productBranchRemove(Request $request, string $product, int $outlet): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $seat = $this->planService()->removeBranch($this->tenant(), $product, $outlet, $request->user()?->getKey());

        return response()->json(['data' => ['outlet_id' => (int) $seat->outlet_id, 'status' => $seat->status]]);
    }

    public function productSubscriptionCancel(Request $request, string $product): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $sub = $this->planService()->cancel($this->tenant(), $product, $request->user()?->getKey());

        return response()->json(['data' => $sub ? ['id' => $sub->getKey(), 'status' => $sub->status] : null]);
    }

    public function productSubscriptionUsage(Request $request, string $product): JsonResponse
    {
        $tenant = $this->tenant();

        return response()->json(['data' => $this->planService()->quotaSummary($tenant, $product)]);
    }

    public function productSubscriptionSchedule(Request $request, string $product): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $data = $request->validate([
            'plan_slug' => 'required|string|max:60',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly',
            'effective_at' => 'required|date|after:now',
        ]);
        $sub = $this->planService()->scheduledChange(
            $this->tenant(), $product, $data['plan_slug'], $data['billing_cycle'] ?? 'monthly',
            \Illuminate\Support\Carbon::parse($data['effective_at']), $request->user()?->getKey()
        );

        return response()->json(['data' => [
            'subscription_id' => $sub->getKey(), 'product_slug' => $sub->product_slug,
            'scheduled_plan_id' => $sub->scheduled_plan_id,
            'scheduled_plan_slug' => $sub->scheduledPlan?->slug,
            'scheduled_billing_cycle' => $sub->scheduled_billing_cycle,
            'scheduled_at' => $sub->scheduled_at?->toIso8601String(),
        ]]);
    }

    public function productSubscriptionCancelSchedule(Request $request, string $product): JsonResponse
    {
        if ($denied = $this->requirePlanManager($request)) {
            return $denied;
        }
        $sub = $this->planService()->cancelScheduledChange($this->tenant(), $product, $request->user()?->getKey());

        return response()->json(['data' => $sub ? [
            'subscription_id' => $sub->getKey(), 'scheduled_plan_id' => $sub->scheduled_plan_id,
            'scheduled_at' => $sub->scheduled_at?->toIso8601String(),
        ] : null]);
    }

    /** @param array<string,mixed> $result */
    private function subscriptionPayload(array $result): array
    {
        $sub = $result['subscription'];
        $quote = $result['quote'];
        unset($quote['plan']);

        return [
            'subscription' => [
                'id' => $sub->getKey(), 'product_slug' => $sub->product_slug,
                'plan_slug' => $sub->plan?->slug, 'plan_name' => $sub->plan?->name,
                'billing_cycle' => $sub->billing_cycle, 'status' => $sub->status,
                'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
                'current_period_ends_at' => $sub->current_period_ends_at?->toIso8601String(),
            ],
            'seats' => collect($result['seats'])->map(fn ($s) => [
                'outlet_id' => (int) $s->outlet_id, 'outlet_name' => $s->outlet_name,
                'outlet_code' => $s->outlet_code, 'is_included' => (bool) $s->is_included,
                'unit_price' => (int) $s->unit_price, 'status' => $s->status,
            ])->values()->all(),
            'quote' => $quote,
            'invoice' => $result['invoice'] ? [
                'id' => $result['invoice']->getKey(), 'number' => $result['invoice']->number,
                'amount' => (int) $result['invoice']->amount, 'status' => $result['invoice']->status,
            ] : null,
            'credit_note' => $result['credit_note'] ? [
                'id' => $result['credit_note']->getKey(), 'number' => $result['credit_note']->number,
                'amount' => (int) $result['credit_note']->amount,
            ] : null,
        ];
    }

    public function contract(): JsonResponse
    {
        return response()->json([
            'data' => [
                'core_api_version' => config('saas.core_api_version'),
                'authentication' => 'Sanctum Bearer token dari POST /api/v1/login; tenant dipilih tervalidasi via X-Tenant-Slug atau cookie.',
                'headers' => [
                    'Authorization' => 'Bearer <token>',
                    'X-Tenant-Slug' => 'slug tenant (wajib untuk multi-tenant; divalidasi keanggotaan)',
                    'X-Product' => 'slug produk (wajib untuk endpoint produk)',
                    'X-Branch-Id' => 'opsional; divalidasi terhadap outlet & akses user',
                ],
                'endpoints' => [
                    'GET /api/core/v1/context' => 'Tenant, user, membership, cabang, produk aktif.',
                    'GET /api/core/v1/subscription' => 'Status langganan, plan, periode, produk entitled.',
                    'GET /api/core/v1/branches' => 'Daftar cabang/outlet sesuai scope pengguna.',
                    'GET /api/core/v1/users' => 'Daftar pengguna tenant (owner/admin/manager).',
                    'GET /api/core/v1/financial/summary' => 'Ringkasan keuangan konsolidasi sesuai scope & outlet.',
                    'GET /api/core/v1/reports/metadata' => 'Daftar laporan & format export yang tersedia.',
                    'GET /api/core/v1/integration/context' => 'Konteks integrasi via Company API key (X-Api-Key).',
                    'GET /api/core/v1/products' => 'Daftar produk + status entitlement tenant.',
                    'POST /api/core/v1/products/{product}/activate' => 'Aktifkan produk (owner/admin).',
                    'DELETE /api/core/v1/products/{product}' => 'Nonaktifkan produk (owner/admin).',
                    'GET /api/core/v1/health' => 'Health check core + DB tenant.',
                    'POST /api/core/v1/licenses/validate' => 'Validasi license key + aktivasi perangkat + token pendek.',
                    'GET /api/core/v1/product-plans' => 'Katalog plan per aplikasi (harga & outlet termasuk).',
                    'GET /api/core/v1/subscription/products' => 'Langganan per aplikasi + branch seat + usage tenant.',
                    'POST /api/core/v1/subscription/products/quote' => 'Simulasi harga aplikasi + outlet tambahan + prorasi.',
                    'POST /api/core/v1/subscription/products/subscribe' => 'Berlangganan aplikasi (owner/admin/manager).',
                    'POST /api/core/v1/subscription/products/{product}/change' => 'Ganti plan aplikasi dengan guard downgrade.',
                    'POST /api/core/v1/subscription/products/{product}/branches' => 'Tambah branch seat/outlet aplikasi.',
                    'DELETE /api/core/v1/subscription/products/{product}/branches/{outlet}' => 'Lepas branch seat aplikasi.',
                    'GET /api/core/v1/subscription/products/{product}/usage' => 'Ringkasan kuota/overage aplikasi periode berjalan.',
                    'POST /api/core/v1/subscription/products/{product}/schedule' => 'Jadwalkan ganti plan aplikasi.',
                    'DELETE /api/core/v1/subscription/products/{product}/schedule' => 'Batalkan jadwal ganti plan aplikasi.',
                    'GET /api/core/v1/contract' => 'Dokumen kontrak ini.',
                ],
            ],
        ]);
    }
}
