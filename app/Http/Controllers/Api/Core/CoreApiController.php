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
        if (! $reseller) {
            return response()->json(['message' => 'Branding tidak ditemukan.', 'code' => 'BRANDING_NOT_FOUND'], 404);
        }

        return response()->json([
            'data' => [
                'reseller_code' => $reseller->code,
                'brand_name' => $reseller->brand_name ?: $reseller->name,
                'logo_url' => $reseller->logo_url,
                'primary_color' => $reseller->primary_color ?: '#2563eb',
                'email_from_name' => $reseller->email_from_name ?: ($reseller->brand_name ?: $reseller->name),
            ],
        ]);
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
                    'GET /api/core/v1/products' => 'Daftar produk + status entitlement tenant.',
                    'POST /api/core/v1/products/{product}/activate' => 'Aktifkan produk (owner/admin).',
                    'DELETE /api/core/v1/products/{product}' => 'Nonaktifkan produk (owner/admin).',
                    'GET /api/core/v1/health' => 'Health check core + DB tenant.',
                    'POST /api/core/v1/licenses/validate' => 'Validasi license key + aktivasi perangkat + token pendek.',
                    'GET /api/core/v1/contract' => 'Dokumen kontrak ini.',
                ],
            ],
        ]);
    }
}
