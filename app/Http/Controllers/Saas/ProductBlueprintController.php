<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\ProductReadinessSnapshot;
use App\Models\Saas\SaasAuditLog;
use App\Services\Saas\ProductBlueprintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductBlueprintController extends Controller
{
    public function __construct(private ProductBlueprintService $blueprints) {}

    public function index()
    {
        $this->blueprints->ensureDefaults();
        $products = Product::where('is_tenant_product', true)
            ->where('is_platform', false)->where('is_related_repository', false)
            ->orderBy('sort_order')->get();
        $rows = $products->map(function (Product $p) {
            $blueprint = $this->blueprints->blueprintFor($p);

            return [
                'product' => $p,
                'blueprint' => $blueprint,
                'readiness' => $this->blueprints->readiness($p),
            ];
        });

        return view('saas.product-blueprints', [
            'rows' => $rows,
            'snapshots' => ProductReadinessSnapshot::with('product')->latest('id')->limit(15)->get(),
        ]);
    }

    public function show(Product $product)
    {
        $blueprint = $this->blueprints->blueprintFor($product);
        $readiness = $this->blueprints->readiness($product);
        $features = $blueprint?->features ?? collect();
        $modules = $features->groupBy('module_key');

        return view('saas.product-blueprint-show', [
            'product' => $product,
            'blueprint' => $blueprint,
            'readiness' => $readiness,
            'modules' => $modules,
            'snapshots' => ProductReadinessSnapshot::where('product_id', $product->getKey())->latest('id')->limit(10)->get(),
        ]);
    }

    public function seed(Request $request)
    {
        $this->blueprints->ensureDefaults();
        $this->audit('product_blueprint.seeded', 'Blueprint produk POS dipastikan lengkap.');
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Blueprint 5 produk POS berhasil dipastikan/di-seed.');
    }

    public function updateFeature(Request $request, Product $product, string $feature)
    {
        $data = $request->validate([
            'status' => 'required|in:planned,in_progress,contracted,verified,blocked',
            'evidence' => 'nullable|string|max:2000',
        ]);
        $updated = $this->blueprints->updateFeature($product, $feature, $data['status'], $data['evidence'] ?? null);
        $this->audit('product_blueprint.feature_updated', $product->slug.'/'.$feature.' → '.$updated->status.'.');

        return back()->with('success', 'Status fitur '.$updated->feature_name.' diperbarui.');
    }

    public function snapshot(Product $product)
    {
        $snap = $this->blueprints->snapshot($product, Auth::guard('saas')->id());
        $this->audit('product_blueprint.snapshot', 'Snapshot readiness '.$product->slug.' platform='.$snap->platform_score.' implementasi='.$snap->implementation_score.'.');

        return back()->with('success', 'Snapshot readiness disimpan.');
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
