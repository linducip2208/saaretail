<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\DiscountTemplate;
use App\Models\GiftCard;
use App\Models\LoyaltyReward;
use App\Models\MembershipTier;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\VolumePricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * CRUD Tillora untuk modul Promo/Loyalitas: template diskon, harga grosir
 * (volume), kupon gift-card, dan bundling. Gate: *-loyalitas.
 */
class PromoController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    private function outlets()
    {
        return Outlet::where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    public const DISCOUNT_TYPES = ['percent', 'fixed', 'buy_x_get_y', 'happy_hour'];

    // ── Template diskon ───────────────────────────────────────────

    public function discountCreate()
    {
        $this->need('create-loyalitas');

        return view('app.pages.promo-discount-form', [
            'discount' => new DiscountTemplate(['type' => 'percent', 'active' => true]),
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    private function discountData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:' . implode(',', self::DISCOUNT_TYPES),
            'value' => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'buy_quantity' => 'nullable|integer|min:1',
            'get_quantity' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'outlet_id' => 'nullable|exists:outlets,id',
            'product_id' => 'nullable|exists:products,id',
            'happy_start' => 'nullable|date_format:H:i',
            'happy_end' => 'nullable|date_format:H:i',
            'days' => 'nullable|string|max:50',
            'active' => 'nullable|boolean',
        ]);
        $data['min_purchase'] = $data['min_purchase'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        $this->authorizeOutlet($data['outlet_id'] ?? null, false);

        return $data;
    }

    public function discountStore(Request $request)
    {
        $this->need('create-loyalitas');

        DiscountTemplate::create($this->discountData($request));

        return redirect('/app/discounts')->with('success', 'Template diskon dibuat.');
    }

    public function discountEdit(DiscountTemplate $discount)
    {
        $this->need('edit-loyalitas');

        return view('app.pages.promo-discount-form', [
            'discount' => $discount,
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function discountUpdate(Request $request, DiscountTemplate $discount)
    {
        $this->need('edit-loyalitas');

        $discount->update($this->discountData($request, $discount->id));

        return redirect('/app/discounts')->with('success', 'Template diskon disimpan.');
    }

    public function discountDestroy(DiscountTemplate $discount)
    {
        $this->need('delete-loyalitas');
        $discount->delete();

        return redirect('/app/discounts')->with('success', 'Template diskon dihapus.');
    }

    // ── Harga grosir (volume pricing) ─────────────────────────────

    public function volumeCreate()
    {
        $this->need('create-loyalitas');

        return view('app.pages.promo-volume-form', [
            'volume' => new VolumePricing(['active' => true]),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'groups' => CustomerGroup::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function volumeData(Request $request): array
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'min_qty' => 'required|integer|min:2',
            'max_qty' => 'nullable|integer|min:1|gte:min_qty',
            'unit_price' => 'nullable|numeric|min:0',
            'discount_type' => 'nullable|in:percent,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->boolean('active', true);

        return $data;
    }

    public function volumeStore(Request $request)
    {
        $this->need('create-loyalitas');

        VolumePricing::create($this->volumeData($request));

        return redirect('/app/discounts')->with('success', 'Harga grosir dibuat.');
    }

    public function volumeEdit(VolumePricing $volume)
    {
        $this->need('edit-loyalitas');

        return view('app.pages.promo-volume-form', [
            'volume' => $volume,
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'groups' => CustomerGroup::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function volumeUpdate(Request $request, VolumePricing $volume)
    {
        $this->need('edit-loyalitas');

        $volume->update($this->volumeData($request));

        return redirect('/app/discounts')->with('success', 'Harga grosir disimpan.');
    }

    public function volumeDestroy(VolumePricing $volume)
    {
        $this->need('delete-loyalitas');
        $volume->delete();

        return redirect('/app/discounts')->with('success', 'Harga grosir dihapus.');
    }

    // ── Kupon gift-card ───────────────────────────────────────────

    public function couponCreate()
    {
        $this->need('create-loyalitas');

        return view('app.pages.promo-coupon-form', [
            'coupon' => new GiftCard(['status' => 'active', 'max_usage' => 1]),
            'customers' => Customer::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    private function couponData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:gift_cards,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'type' => 'required|in:nominal,discount_percent',
            'value' => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
            'valid_from' => 'required|date',
            'valid_until' => 'required|date|after_or_equal:valid_from',
            'max_usage' => 'required|integer|min:1|max:1000000',
            'status' => 'required|in:active,used,expired,cancelled',
        ]);
        $data['min_purchase'] = $data['min_purchase'] ?? 0;

        return $data;
    }

    public function couponStore(Request $request)
    {
        $this->need('create-loyalitas');

        GiftCard::create($this->couponData($request) + [
            'used_count' => 0,
            'remaining_balance' => $request->input('type') === 'nominal' ? $request->input('value') : 0,
            'created_by' => auth()->id(),
            'status' => 'active',
        ]);

        return redirect('/app/coupons')->with('success', 'Kupon dibuat.');
    }

    public function couponEdit(GiftCard $coupon)
    {
        $this->need('edit-loyalitas');

        return view('app.pages.promo-coupon-form', [
            'coupon' => $coupon,
            'customers' => Customer::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function couponUpdate(Request $request, GiftCard $coupon)
    {
        $this->need('edit-loyalitas');

        $coupon->update($this->couponData($request, $coupon->id));

        return redirect('/app/coupons')->with('success', 'Kupon disimpan.');
    }

    public function couponDestroy(GiftCard $coupon)
    {
        $this->need('delete-loyalitas');
        abort_if($coupon->usages()->exists(), 422, 'Kupon yang sudah dipakai tidak bisa dihapus (nonaktifkan saja).');
        $coupon->delete();

        return redirect('/app/coupons')->with('success', 'Kupon dihapus.');
    }

    // ── Bundling ──────────────────────────────────────────────────

    public function bundleCreate()
    {
        $this->need('create-loyalitas');

        return view('app.pages.promo-bundle-form', [
            'bundle' => new Bundle(['active' => true]),
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'selling_price']),
        ]);
    }

    private function bundleData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'outlet_id' => 'required|exists:outlets,id',
            'bundle_price' => 'required|numeric|min:1',
            'description' => 'nullable|string|max:1000',
            'active' => 'nullable|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:999',
        ]);
        $data['active'] = $request->boolean('active', true);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        return $data;
    }

    public function bundleStore(Request $request)
    {
        $this->need('create-loyalitas');
        $data = $this->bundleData($request);

        DB::transaction(function () use ($data) {
            $bundle = Bundle::create([
                'outlet_id' => $data['outlet_id'],
                'name' => $data['name'],
                'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(6)),
                'bundle_price' => $data['bundle_price'],
                'description' => $data['description'] ?? null,
                'active' => $data['active'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
            ]);
            foreach ($data['items'] as $row) {
                $bundle->items()->create([
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                ]);
            }
        });

        return redirect('/app/promotions')->with('success', 'Bundling dibuat.');
    }

    public function bundleDestroy(Bundle $bundle)
    {
        $this->need('delete-loyalitas');

        DB::transaction(function () use ($bundle) {
            $bundle->items()->delete();
            $bundle->delete();
        });

        return redirect('/app/promotions')->with('success', 'Bundling dihapus.');
    }

    // ── Varian produk (SKU/barcode otomatis bila kosong) ──────────

    public function variantCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.promo-variant-form', [
            'variant' => new ProductVariant(['current_stock' => 0]),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    private function variantData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100|unique:product_variants,sku' . ($ignoreId ? ',' . $ignoreId : ''),
            'barcode' => 'nullable|string|max:100',
            'cost_price' => 'nullable|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store(
                \App\Support\Saas\TenantFiles::dir('products/variants'), 'public'
            );
        }

        return $data;
    }

    public function variantStore(Request $request)
    {
        $this->need('create-inventori');

        ProductVariant::create($this->variantData($request));

        return redirect('/app/product-variants')->with('success', 'Varian dibuat.');
    }

    public function variantEdit(ProductVariant $variant)
    {
        $this->need('edit-inventori');

        return view('app.pages.promo-variant-form', [
            'variant' => $variant,
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function variantUpdate(Request $request, ProductVariant $variant)
    {
        $this->need('edit-inventori');

        $old = (string) ($variant->image ?? '');
        $variant->update($this->variantData($request, $variant->id));

        // Hapus file lama bila diganti (gagal tulis DB tak menghilangkan foto).
        $new = (string) ($variant->fresh()->image ?? '');
        if ($old !== '' && $new !== '' && $old !== $new && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        return redirect('/app/product-variants')->with('success', 'Varian disimpan.');
    }

    public function variantDestroy(ProductVariant $variant)
    {
        $this->need('delete-inventori');
        if ($variant->orderItems()->exists() || $variant->stockMovements()->exists() || $variant->stockOpnameItems()->exists()) {
            return back()->withErrors(['variant' => 'Varian sudah dipakai transaksi/mutasi — tidak bisa dihapus.']);
        }
        $variant->delete();

        return redirect('/app/product-variants')->with('success', 'Varian dihapus.');
    }

    // ── Tier keanggotaan ───────────────────────────────────────────

    public function tierCreate()
    {
        $this->need('create-loyalitas');

        return view('app.pages.promo-tier-form', ['tier' => new MembershipTier(['active' => true, 'sort_order' => 0])]);
    }

    private function tierData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'min_spent' => 'nullable|numeric|min:0',
            'min_orders' => 'nullable|integer|min:0',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'point_multiplier' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->boolean('active', true);

        return $data;
    }

    public function tierStore(Request $request)
    {
        $this->need('create-loyalitas');

        MembershipTier::create($this->tierData($request));

        return redirect('/app/loyalty-program')->with('success', 'Tier dibuat.');
    }

    public function tierEdit(MembershipTier $tier)
    {
        $this->need('edit-loyalitas');

        return view('app.pages.promo-tier-form', ['tier' => $tier]);
    }

    public function tierUpdate(Request $request, MembershipTier $tier)
    {
        $this->need('edit-loyalitas');

        $tier->update($this->tierData($request));

        return redirect('/app/loyalty-program')->with('success', 'Tier disimpan.');
    }

    public function tierDestroy(MembershipTier $tier)
    {
        $this->need('delete-loyalitas');
        if ($tier->customers()->exists()) {
            return back()->withErrors(['tier' => "Tier dipakai {$tier->customers()->count()} pelanggan — pindahkan dulu."]);
        }
        $tier->delete();

        return redirect('/app/loyalty-program')->with('success', 'Tier dihapus.');
    }

    // ── Reward loyalitas ──────────────────────────────────────────

    public function rewardCreate()
    {
        $this->need('create-loyalitas');

        return view('app.pages.promo-reward-form', ['reward' => new LoyaltyReward(['active' => true])]);
    }

    private function rewardData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'points_required' => 'required|integer|min:1',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->boolean('active', true);

        return $data;
    }

    public function rewardStore(Request $request)
    {
        $this->need('create-loyalitas');

        LoyaltyReward::create($this->rewardData($request));

        return redirect('/app/loyalty-program')->with('success', 'Reward dibuat.');
    }

    public function rewardEdit(LoyaltyReward $reward)
    {
        $this->need('edit-loyalitas');

        return view('app.pages.promo-reward-form', ['reward' => $reward]);
    }

    public function rewardUpdate(Request $request, LoyaltyReward $reward)
    {
        $this->need('edit-loyalitas');

        $reward->update($this->rewardData($request));

        return redirect('/app/loyalty-program')->with('success', 'Reward disimpan.');
    }

    public function rewardDestroy(LoyaltyReward $reward)
    {
        $this->need('delete-loyalitas');
        $reward->delete();

        return redirect('/app/loyalty-program')->with('success', 'Reward dihapus.');
    }
}
