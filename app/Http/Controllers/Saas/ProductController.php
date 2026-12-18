<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\SaasAuditLog;
use App\Services\Saas\ProductRegistryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductRegistryService $registry) {}

    public function index()
    {
        return view('saas.products', [
            'products' => Product::withCount(['entitlements', 'versions'])
                ->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = $this->registry->create($data);
        $this->audit('product.created', "Produk {$product->slug} dibuat.");
        $this->registry->ensureDefaults();

        return back()->with('success', 'Produk '.$product->name.' dibuat.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        unset($data['slug']);
        $to = $data['status'] ?? null;
        unset($data['status']);
        if ($product->isDirty() || $data) {
            $this->registry->update($product, $data);
        }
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

    private function validated(Request $request, ?Product $product = null): array
    {
        $creating = $product === null;
        $slugRule = $creating
            ? ['required', 'string', 'max:50', 'unique:central.saas_products,slug']
            : ['sometimes', 'string', 'max:50'];

        $data = $request->validate([
            'slug' => $slugRule,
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
        ]);
        if ($creating) {
            $data['subscription_eligible'] = $request->boolean('subscription_eligible', true);
            $data['status'] = $data['status'] ?? 'draft';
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
