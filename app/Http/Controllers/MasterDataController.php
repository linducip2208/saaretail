<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Master data di UI Tillora: kategori, brand, satuan, metode pembayaran.
 */
class MasterDataController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses untuk aksi ini.');
    }

    private static function uniqueSlug(string $model, string $name, mixed $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 2;
        while ($model::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    // ── Kategori ───────────────────────────────────────────────

    public function categories(Request $request)
    {
        $this->need('view-master-data');

        return view('app.pages.master-categories', [
            'rows' => Category::withCount('products')->orderBy('name')
                ->when($request->q, fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
                ->paginate(20)->withQueryString(),
            'editing' => $request->edit ? Category::findOrFail($request->edit) : null,
        ]);
    }

    public function categoryStore(Request $request)
    {
        $this->need('create-master-data');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'parent_id' => 'nullable|exists:categories,id',
            'active' => 'nullable|boolean',
        ]);

        Category::create($data + [
            'slug' => self::uniqueSlug(Category::class, $data['name']),
            'active' => $request->boolean('active', true),
        ]);

        return back()->with('success', 'Kategori dibuat.');
    }

    public function categoryUpdate(Request $request, Category $category)
    {
        $this->need('edit-master-data');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'parent_id' => 'nullable|exists:categories,id|not_in:' . $category->id,
            'active' => 'nullable|boolean',
        ]);

        $category->update($data + [
            'slug' => self::uniqueSlug(Category::class, $data['name'], $category->id),
            'active' => $request->boolean('active'),
        ]);

        return redirect()->route('master.categories')->with('success', 'Kategori disimpan.');
    }

    public function categoryDestroy(Category $category)
    {
        $this->need('delete-master-data');

        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Kategori dipakai ' . $category->products()->count() . ' produk.']);
        }
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    // ── Brand ──────────────────────────────────────────────────

    public function brands(Request $request)
    {
        $this->need('view-master-data');

        return view('app.pages.master-brands', [
            'rows' => Brand::withCount('products')->orderBy('name')
                ->when($request->q, fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
                ->paginate(20)->withQueryString(),
            'editing' => $request->edit ? Brand::findOrFail($request->edit) : null,
        ]);
    }

    public function brandStore(Request $request)
    {
        $this->need('create-master-data');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'active' => 'nullable|boolean',
        ]);

        Brand::create($data + [
            'slug' => self::uniqueSlug(Brand::class, $data['name']),
            'active' => $request->boolean('active', true),
        ]);

        return back()->with('success', 'Brand dibuat.');
    }

    public function brandUpdate(Request $request, Brand $brand)
    {
        $this->need('edit-master-data');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'active' => 'nullable|boolean',
        ]);

        $brand->update($data + [
            'slug' => self::uniqueSlug(Brand::class, $data['name'], $brand->id),
            'active' => $request->boolean('active'),
        ]);

        return redirect()->route('master.brands')->with('success', 'Brand disimpan.');
    }

    public function brandDestroy(Brand $brand)
    {
        $this->need('delete-master-data');

        if ($brand->products()->exists()) {
            return back()->withErrors(['brand' => 'Brand dipakai ' . $brand->products()->count() . ' produk.']);
        }
        $brand->delete();

        return back()->with('success', 'Brand dihapus.');
    }

    // ── Satuan ─────────────────────────────────────────────────

    public function units(Request $request)
    {
        $this->need('view-master-data');

        return view('app.pages.master-units', [
            'rows' => Unit::withCount('products')->orderBy('name')
                ->when($request->q, fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
                ->paginate(20)->withQueryString(),
            'editing' => $request->edit ? Unit::findOrFail($request->edit) : null,
        ]);
    }

    public function unitStore(Request $request)
    {
        $this->need('create-master-data');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:units,code',
        ]);
        Unit::create($data);

        return back()->with('success', 'Satuan dibuat.');
    }

    public function unitUpdate(Request $request, Unit $unit)
    {
        $this->need('edit-master-data');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:units,code,' . $unit->id,
        ]);
        $unit->update($data);

        return redirect()->route('master.units')->with('success', 'Satuan disimpan.');
    }

    public function unitDestroy(Unit $unit)
    {
        $this->need('delete-master-data');

        if (Product::where('unit_id', $unit->id)->exists()) {
            return back()->withErrors(['unit' => 'Satuan masih dipakai produk.']);
        }
        $unit->delete();

        return back()->with('success', 'Satuan dihapus.');
    }

    // ── Metode pembayaran ──────────────────────────────────────

    public function paymentMethods(Request $request)
    {
        $this->need('view-finance');

        return view('app.pages.master-payment-methods', [
            'rows' => PaymentMethod::orderBy('name')
                ->when($request->q, fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
                ->paginate(20)->withQueryString(),
            'editing' => $request->edit ? PaymentMethod::findOrFail($request->edit) : null,
            'types' => ['offline' => 'Offline (tunai/debit)', 'qris' => 'QRIS', 'ewallet' => 'E-Wallet', 'transfer' => 'Transfer bank', 'gateway' => 'Payment gateway'],
        ]);
    }

    public function paymentMethodStore(Request $request)
    {
        $this->need('create-finance');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:payment_methods,code',
            'type' => 'required|in:offline,qris,ewallet,transfer,gateway',
            'active' => 'nullable|boolean',
        ]);
        PaymentMethod::create($data + ['active' => $request->boolean('active', true)]);

        return back()->with('success', 'Metode pembayaran dibuat.');
    }

    public function paymentMethodUpdate(Request $request, PaymentMethod $method)
    {
        $this->need('edit-finance');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:payment_methods,code,' . $method->id,
            'type' => 'required|in:offline,qris,ewallet,transfer,gateway',
            'active' => 'nullable|boolean',
        ]);
        $method->update($data + ['active' => $request->boolean('active')]);

        return redirect()->route('master.payment-methods')->with('success', 'Metode pembayaran disimpan.');
    }

    public function paymentMethodDestroy(PaymentMethod $method)
    {
        $this->need('delete-finance');

        if ($method->payments()->exists()) {
            return back()->withErrors(['payment_method' => 'Metode sudah dipakai transaksi. Nonaktifkan saja.']);
        }
        $method->delete();

        return back()->with('success', 'Metode pembayaran dihapus.');
    }
}
