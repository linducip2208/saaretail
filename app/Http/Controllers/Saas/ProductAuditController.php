<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Product;
use App\Models\Saas\ProductAudit;
use App\Services\Saas\ApplicationAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductAuditController extends Controller
{
    public function __construct(private ApplicationAuditService $audits) {}

    public function index(Request $request)
    {
        $query = ProductAudit::with(['product', 'auditor'])->withCount('categories')->latest('audited_at')->latest('id');
        if ($productId = $request->input('product_id')) {
            $query->where('product_id', $productId);
        }
        if ($status = $request->input('status')) {
            $query->where('overall_status', $status);
        }
        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', '%'.$q.'%')->orWhere('summary', 'like', '%'.$q.'%')
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', '%'.$q.'%')->orWhere('slug', 'like', '%'.$q.'%'));
            });
        }

        return view('saas.audits', [
            'audits' => $query->paginate(15)->withQueryString(),
            'products' => Product::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'is_platform']),
            'filters' => $request->only(['product_id', 'status', 'q']),
        ]);
    }

    public function create(Request $request)
    {
        return view('saas.audit-create', [
            'products' => Product::orderBy('sort_order')->orderBy('name')->get(),
            'selectedProductId' => $request->integer('product_id') ?: null,
            'categories' => ApplicationAuditService::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:central.saas_products,id',
            'title' => 'nullable|string|max:190',
            'summary' => 'nullable|string|max:2000',
            'audited_at' => 'nullable|date',
            'categories' => 'required|array',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $audit = $this->audits->record($product, $data['categories'], [
            'title' => $data['title'] ?? null,
            'summary' => $data['summary'] ?? null,
            'audited_at' => $data['audited_at'] ?? null,
            'audit_type' => 'manual',
            'source' => 'manual',
        ], Auth::guard('saas')->id());

        return redirect()->route('saas.audits.show', $audit->getKey())->with('success', 'Audit disimpan (skor '.(string) ($audit->overall_score ?? 'N/A').').');
    }

    public function show(ProductAudit $audit)
    {
        $audit->load(['product', 'categories', 'auditor']);

        return view('saas.audit-show', [
            'audit' => $audit,
            'categories' => ApplicationAuditService::CATEGORIES,
        ]);
    }

    public function runRepositoryAudit(Product $product)
    {
        $audit = $this->audits->runRepositoryAudit($product, Auth::guard('saas')->id());
        $label = $audit->overall_score === null ? 'NOT AUDITED' : $audit->overall_score.'/100 ('.$audit->overall_status.')';

        return redirect()->route('saas.audits.show', $audit->getKey())
            ->with('success', 'Audit '.$product->name.' selesai: '.$label.'.');
    }
}
