<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Plan;
use App\Models\Saas\Product;
use App\Models\Saas\ProductAudit;
use App\Models\Saas\ProductAuditCategory;
use App\Models\Saas\ProductVersion;
use App\Models\Saas\SaasAuditLog;
use App\Services\Saas\ApplicationAuditService;
use App\Services\Saas\GitHubRepositoryService;
use App\Services\Saas\ProductRegistryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductRegistryService $registry) {}

    public function dashboard()
    {
        $products = Product::with(['latestAudit.categories'])
            ->withCount(['entitlements as active_entitlements_count' => fn ($q) => $q->where('status', 'enabled')])
            ->orderBy('sort_order')->orderBy('name')->get();

        $tenantProducts = $products->where('is_platform', false)->where('is_related_repository', false);
        $latestAudits = $products->pluck('latestAudit')->filter();
        $scored = $latestAudits->filter(fn ($a) => $a->overall_score !== null);

        $categoryStats = [];
        foreach (ApplicationAuditService::CATEGORIES as $key => $label) {
            $rows = $latestAudits->flatMap(fn ($a) => $a->categories->where('category_key', $key));
            $scoredRows = $rows->whereNotNull('score');
            $avg = $scoredRows->isEmpty() ? null : (int) round($scoredRows->avg('score'));
            $categoryStats[$key] = [
                'label' => $label,
                'score' => $avg,
                'status' => ApplicationAuditService::statusForScore($avg),
                'audited' => $scoredRows->count(),
            ];
        }

        return view('saas.products-dashboard', [
            'products' => $products,
            'totalProducts' => $products->count(),
            'activeProducts' => $tenantProducts->whereIn('status', ['published', 'active'])->count(),
            'productionReady' => $tenantProducts->whereIn('production_status', ['ready', 'live'])->count(),
            'notAudited' => $products->filter(fn ($p) => ! $p->latestAudit || $p->latestAudit->overall_score === null || $p->latestAudit->overall_status === 'not_audited')->count(),
            'criticalFindings' => $products->filter(fn ($p) => $p->latestAudit && ($p->latestAudit->overall_status === 'fail' || $p->latestAudit->categories->contains('status', 'fail')))->count(),
            'integrationCounts' => $products->groupBy('integration_status')->map->count(),
            'averageReadiness' => $scored->isEmpty() ? null : (int) round($scored->avg('overall_score')),
            'categoryStats' => $categoryStats,
            'recentAudits' => ProductAudit::with(['product', 'auditor'])->latest('audited_at')->latest('id')->limit(10)->get(),
            'platformCount' => $products->where('is_platform', true)->count(),
            'relatedCount' => $products->where('is_related_repository', true)->count(),
            'plansActive' => Plan::where('active', true)->count(),
        ]);
    }

    public function index(Request $request)
    {
        $query = Product::with('latestAudit')->withCount([
            'entitlements as active_entitlements_count' => fn ($q) => $q->where('status', 'enabled'),
            'audits as audits_count',
        ]);
        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('product_code', 'like', '%'.$q.'%')
                    ->orWhere('slug', 'like', '%'.$q.'%')
                    ->orWhere('repository_url', 'like', '%'.$q.'%');
            });
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($dev = $request->input('development_status')) {
            $query->where('development_status', $dev);
        }
        if ($prod = $request->input('production_status')) {
            $query->where('production_status', $prod);
        }
        if ($integration = $request->input('integration_status')) {
            $query->where('integration_status', $integration);
        }
        if ($request->input('type') === 'platform') {
            $query->where('is_platform', true);
        } elseif ($request->input('type') === 'related') {
            $query->where('is_related_repository', true);
        } elseif ($request->input('type') === 'tenant') {
            $query->where('is_platform', false)->where('is_related_repository', false)->where('is_tenant_product', true);
        }
        $sort = $request->input('sort', 'default');
        match ($sort) {
            'name' => $query->orderBy('name'),
            'version' => $query->orderByDesc('version'),
            'last_audit' => $query->orderByDesc('last_audit_at'),
            'synced' => $query->orderByDesc('repository_last_synced_at'),
            default => $query->orderBy('sort_order')->orderBy('name'),
        };

        return view('saas.products', [
            'products' => $query->paginate(12)->withQueryString(),
            'filters' => $request->only(['q', 'status', 'development_status', 'production_status', 'integration_status', 'type', 'sort']),
        ]);
    }

    public function show(Product $product)
    {
        $product->load([
            'versions' => fn ($q) => $q->orderByDesc('id'),
            'audits.categories',
            'audits.auditor',
            'repositorySyncs' => fn ($q) => $q->limit(10),
            'latestAudit.categories',
            'relatedTo',
            'relatedRepositories',
        ]);
        $product->loadCount(['entitlements as active_entitlements_count' => fn ($q) => $q->where('status', 'enabled')]);

        return view('saas.product-show', [
            'product' => $product,
            'latestAudit' => $product->latestAudit,
            'categoryLabels' => ApplicationAuditService::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (empty($data['product_code'])) {
            $data['product_code'] = strtoupper(preg_replace('/[^a-z0-9]/i', '', $data['slug']));
        }
        $product = $this->registry->create($data);
        $this->audit('product.created', "Produk {$product->slug} dibuat.");

        return back()->with('success', 'Produk '.$product->name.' dibuat.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        unset($data['slug']);
        $to = $data['status'] ?? null;
        unset($data['status']);
        $this->registry->update($product, $data);
        if ($to && $to !== $product->fresh()->status) {
            $this->registry->transition($product->fresh(), $to);
        }
        $this->audit('product.updated', "Produk {$product->slug} diperbarui.");

        return back()->with('success', 'Produk diperbarui.');
    }

    public function transition(Request $request, Product $product)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Product::STATUSES)],
        ]);
        $this->registry->transition($product, $data['status']);
        $this->audit('product.status', "Produk {$product->slug} → {$data['status']}.");

        return back()->with('success', 'Status produk menjadi '.$data['status'].'.');
    }

    public function syncRepository(Product $product, GitHubRepositoryService $github)
    {
        $res = $github->sync($product, Auth::guard('saas')->id());
        if (! ($res['ok'] ?? false)) {
            $this->audit('product.repository_sync_failed', "Sync repo {$product->slug} gagal: ".($res['status'] ?? 'error').'.');

            return back()->withErrors(['repository' => 'Sinkronisasi repository gagal: '.($res['error'] ?? $res['status'] ?? 'error')]);
        }
        $commit = $res['commit']['sha'] ?? null;
        $branch = (string) ($res['branch'] ?? '-');
        $this->audit('product.repository_synced', "Sync repo {$product->slug} @ ".substr((string) $commit, 0, 7).' ('.$branch.').');

        return back()->with('success', 'Repository tersinkron: '.($res['repo']['owner'].'/'.$res['repo']['repo']).' @ '.$branch.' ('.substr((string) $commit, 0, 7).').');
    }

    public function storeVersion(Request $request, Product $product)
    {
        $data = $request->validate([
            'version' => 'required|string|max:40',
            'min_core_version' => 'nullable|string|max:40',
            'max_core_version' => 'nullable|string|max:40',
            'release_channel' => 'required|in:stable,beta,alpha,rc',
            'status' => 'required|in:draft,published,deprecated,archived',
            'released_at' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
        ]);
        ProductVersion::updateOrCreate(
            ['product_id' => $product->getKey(), 'version' => $data['version']],
            [
                'min_core_version' => $data['min_core_version'] ?? null,
                'max_core_version' => $data['max_core_version'] ?? null,
                'release_channel' => $data['release_channel'],
                'status' => $data['status'],
                'released_at' => $data['released_at'] ?? ($data['status'] === 'published' ? now() : null),
                'notes' => $data['notes'] ?? null,
            ]
        );
        $this->audit('product.version_saved', "Versi {$data['version']} produk {$product->slug} disimpan.");

        return back()->with('success', 'Versi produk disimpan.');
    }

    public function updateIntegration(Request $request, Product $product)
    {
        $data = $request->validate([
            'integration_status' => ['required', Rule::in(Product::INTEGRATION_STATUSES)],
            'integration_notes' => 'nullable|string|max:3000',
            'development_status' => ['nullable', Rule::in(Product::DEVELOPMENT_STATUSES)],
            'production_status' => ['nullable', Rule::in(Product::PRODUCTION_STATUSES)],
        ]);
        $attrs = [
            'integration_status' => $data['integration_status'],
            'integration_notes' => $data['integration_notes'] ?? null,
        ];
        if (! empty($data['development_status'])) {
            $attrs['development_status'] = $data['development_status'];
        }
        if (! empty($data['production_status'])) {
            $attrs['production_status'] = $data['production_status'];
        }
        $product->update($attrs);
        $this->audit('product.integration_updated', "Integrasi {$product->slug} → {$data['integration_status']}.");

        return back()->with('success', 'Status integrasi produk diperbarui.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $creating = $product === null;
        $slugRule = $creating
            ? ['required', 'string', 'max:50', 'unique:central.saas_products,slug']
            : ['sometimes', 'string', 'max:50'];
        $codeRule = $creating
            ? ['nullable', 'string', 'max:40', 'unique:central.saas_products,product_code']
            : ['nullable', 'string', 'max:40', Rule::unique('central.saas_products', 'product_code')->ignore($product->getKey())];

        $data = $request->validate([
            'slug' => $slugRule,
            'product_code' => $codeRule,
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'logo' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:80',
            'category' => 'nullable|string|max:80',
            'version' => 'nullable|string|max:40',
            'api_base_path' => 'nullable|string|max:120',
            'app_route' => 'nullable|string|max:120',
            'min_core_version' => 'nullable|string|max:40',
            'max_core_version' => 'nullable|string|max:40',
            'status' => ['nullable', Rule::in(Product::STATUSES)],
            'release_channel' => 'nullable|string|max:40',
            'maintenance_status' => 'nullable|string|max:40',
            'subscription_eligible' => 'nullable|boolean',
            'docs_url' => 'nullable|string|max:255',
            'repository_url' => 'nullable|string|max:255',
            'repository_visibility' => 'nullable|in:public,private,unknown',
            'framework' => 'nullable|string|max:120',
            'tech_stack' => 'nullable|string|max:1000',
            'development_status' => ['nullable', Rule::in(Product::DEVELOPMENT_STATUSES)],
            'production_status' => ['nullable', Rule::in(Product::PRODUCTION_STATUSES)],
            'integration_status' => ['nullable', Rule::in(Product::INTEGRATION_STATUSES)],
            'integration_notes' => 'nullable|string|max:3000',
            'flutter_repo_url' => 'nullable|string|max:255',
            'is_platform' => 'nullable|boolean',
            'is_tenant_product' => 'nullable|boolean',
            'is_related_repository' => 'nullable|boolean',
            'related_to_product_id' => 'nullable|exists:central.saas_products,id',
            'relation_type' => 'nullable|string|max:40',
            'relation_notes' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ], [], ['slug' => 'Kode Produk', 'product_code' => 'Kode Produk']);
        if (isset($data['product_code'])) {
            $data['product_code'] = strtoupper(trim($data['product_code'])) ?: null;
        }
        if ($creating) {
            $data['subscription_eligible'] = $request->boolean('subscription_eligible', true);
            $data['is_platform'] = $request->boolean('is_platform', false);
            $data['is_tenant_product'] = $request->boolean('is_tenant_product', true);
            $data['is_related_repository'] = $request->boolean('is_related_repository', false);
            $data['status'] = $data['status'] ?? 'draft';
            $data['development_status'] = $data['development_status'] ?? 'development';
            $data['production_status'] = $data['production_status'] ?? 'not_ready';
            $data['integration_status'] = $data['integration_status'] ?? 'not_integrated';
        } else {
            foreach (['subscription_eligible', 'is_platform', 'is_tenant_product', 'is_related_repository'] as $flag) {
                if ($request->has($flag)) {
                    $data[$flag] = $request->boolean($flag);
                }
            }
        }

        return $data;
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
