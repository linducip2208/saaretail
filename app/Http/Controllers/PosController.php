<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SystemSetting;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    /**
     * Token CSRF segar untuk halaman POS yang lama terbuka di HP.
     * Dipakai retry otomatis saat checkout/sync kena 419 (token di meta basi),
     * supaya kasir tidak langsung ditendang ke halaman login.
     */
    public function csrf(): JsonResponse
    {
        return response()->json(['token' => csrf_token()]);
    }

    public function index(): View
    {
        $outlets = auth()->user()?->accessibleOutlets()?->get();
        $paymentMethods = PaymentMethod::where('active', true)->get();
        $taxPercent = (float) (SystemSetting::getValue('tax_percent', '0'));
        $appName = SystemSetting::getAppName();
        $appLogo = SystemSetting::getLogoUrl();
        $receiptFooter = SystemSetting::getValue('receipt_footer', 'Terima kasih telah berbelanja!');
        $storeAddress = SystemSetting::getValue('store_address', '');
        $storePhone = SystemSetting::getValue('store_phone', '');
        $receiptShowLogo = SystemSetting::getBool('receipt_show_logo', true);
        $receiptShowName = SystemSetting::getBool('receipt_show_name', true);
        $receiptShowAddress = SystemSetting::getBool('receipt_show_address', true);
        $receiptShowPhone = SystemSetting::getBool('receipt_show_phone', true);
        $receiptShowFooter = SystemSetting::getBool('receipt_show_footer', true);
        $orderTypes = SystemSetting::getOrderTypes();
        $categories = Category::where('active', true)->orderBy('name')->get(['id', 'name']);
        $currencies = app(\App\Services\CurrencyService::class)->currencies();

        return view('pos.index', compact('outlets', 'paymentMethods', 'taxPercent', 'appName', 'appLogo', 'receiptFooter', 'storeAddress', 'storePhone', 'receiptShowLogo', 'receiptShowName', 'receiptShowAddress', 'receiptShowPhone', 'receiptShowFooter', 'orderTypes', 'categories', 'currencies'));
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'unit', 'variants'])
            ->where('active', true);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('sku', 'like', "%{$request->search}%")
                    ->orWhere('barcode', $request->search);
            });
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderByRaw('current_stock <= 0')->orderBy('name')->paginate(24);
        $outletId = $this->posOutletId($request);
        if ($outletId) {
            $resolver = app(\App\Services\ProductPriceResolver::class);
            $products->getCollection()->transform(function (Product $p) use ($resolver, $outletId) {
                $override = $resolver->override((int) $p->getKey(), $outletId);
                if ($override) {
                    $p->setAttribute('selling_price', $override->selling_price);
                    if ($override->member_price !== null) {
                        $p->setAttribute('member_price', $override->member_price);
                    }
                    if ($override->wholesale_price !== null) {
                        $p->setAttribute('wholesale_price', $override->wholesale_price);
                    }
                    foreach ($p->variants as $v) {
                        $v->setAttribute('selling_price', $override->selling_price);
                    }
                }

                return $p;
            });
        }

        return response()->json($products);
    }

    private function posOutletId(Request $request): ?int
    {
        $user = auth()->user();
        $accessible = $user?->getAccessibleOutletIds() ?? [];
        $requested = (int) $request->input('outlet_id', 0);
        if ($requested > 0 && in_array($requested, $accessible, true)) {
            return $requested;
        }
        if ($accessible !== []) {
            return (int) $accessible[0];
        }

        return $requested > 0 ? $requested : null;
    }

    public function barcode(Request $request, string $barcode): JsonResponse
    {
        // Varian tidak punya outlet sendiri — batasi via produk induk
        // (global scope outlet berlaku di dalam whereHas) + grup OR
        // agar tidak bocor lintas outlet.
        $variant = ProductVariant::with('product.category', 'product.unit')
            ->whereHas('product')
            ->where(fn ($q) => $q->where('barcode', $barcode)->orWhere('sku', $barcode))
            ->first();
        $outletId = $this->posOutletId($request);
        $resolver = app(\App\Services\ProductPriceResolver::class);

        if ($variant) {
            $price = $outletId
                ? $resolver->sellingPrice($variant->product, $variant, $outletId)
                : ($variant->selling_price ?: $variant->product->selling_price);
            return response()->json([
                'id' => $variant->product_id,
                'variant_id' => $variant->id,
                'variant_name' => $variant->name,
                'name' => $variant->product->name.' ('.$variant->name.')',
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'selling_price' => $price,
                'current_stock' => $variant->current_stock,
                'serial_tracking' => $variant->product->serial_tracking ?? 'none',
                'category' => $variant->product->category,
                'unit' => $variant->product->unit,
            ]);
        }

        $product = Product::with(['category', 'unit'])
            ->where('active', true)
            ->where(fn ($q) => $q->where('barcode', $barcode)->orWhere('sku', $barcode))
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }
        if ($outletId) {
            $override = $resolver->override((int) $product->getKey(), $outletId);
            if ($override) {
                $product->setAttribute('selling_price', $override->selling_price);
            }
        }

        return response()->json($product);
    }

    public function receipt(Request $request, int $id): View
    {
        $order = Order::with(['orderItems.product', 'orderItems.productVariant', 'payments.paymentMethod', 'customer', 'outlet', 'user'])
            ->findOrFail($id);

        // Batasi: kasir hanya struk outletnya
        $user = auth()->user();
        if ($user && ! in_array($order->outlet_id, $user->getAccessibleOutletIds())) {
            abort(403, 'Tidak ada akses ke struk ini.');
        }

        $orderData = \App\Support\OrderReceiptData::for($order);

        $cashier = $order->user?->name ?? '-';
        $outlet = $order->outlet?->name ?? 'Outlet';

        return view('prints.receipt', [
            'order' => $orderData,
            'cashier' => $cashier,
            'outlet' => $outlet,
            'size' => in_array($request->query('size'), ['58', '80']) ? $request->query('size') : '80',
            'isReprint' => $request->boolean('reprint') || $request->query('reprint') === '1',
        ]);
    }

    public function checkout(Request $request, CheckoutService $checkout): JsonResponse
    {
        $validTypes = SystemSetting::getValidOrderTypeValues();
        $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty' => 'required|integer|min:1|max:1000',
            // price dari client diabaikan — harga server yang dipakai
            'items.*.price' => 'nullable|numeric|min:0',
            'items.*.serial_numbers' => 'nullable|array',
            'items.*.notes' => 'nullable|string|max:500',
            'outlet_id' => 'required|integer|exists:outlets,id',
            'order_type' => 'nullable|in:'.$validTypes,
            'customer_id' => 'nullable|integer|exists:customers,id',
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'paid_amount' => 'required|numeric|min:0|max:1000000000',
            'use_tax' => 'nullable|boolean',
            'voucher_code' => 'nullable|string|max:100',
            'client_uuid' => 'nullable|string|max:100',
            'currency' => 'nullable|string|size:3',
        ]);

        $user = auth()->user();
        if ($user && ! in_array($request->outlet_id, $user->getAccessibleOutletIds())) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        // Idempotency: double-click / double-tap / retry setelah timeout dengan
        // client_uuid sama = order pernah dibuat. Kembalikan order existing,
        // jangan buat order baru dan jangan potong stok dua kali.
        $clientUuid = $request->input('client_uuid');
        if ($clientUuid) {
            $accessibleIds = $user ? $user->getAccessibleOutletIds() : [];
            $existing = Order::where('client_uuid', $clientUuid)
                ->when($accessibleIds, fn ($q) => $q->whereIn('outlet_id', $accessibleIds))
                ->first();
            if ($existing) {
                return response()->json([
                    'success' => true,
                    'duplicate' => true,
                    'id' => $existing->id,
                    'order_number' => $existing->order_number,
                    'queue_number' => $existing->queue_number,
                    'total' => $existing->total_amount,
                    'change' => $request->paid_amount - $existing->total_amount,
                ]);
            }
        }

        $items = collect($request->items)->map(fn ($i) => [
            'product_id' => (int) $i['id'],
            'product_variant_id' => $i['variant_id'] ?? null,
            'quantity' => (int) $i['qty'],
            'discount_percent' => 0,
            'serial_numbers' => $i['serial_numbers'] ?? [],
            'notes' => $i['notes'] ?? null,
        ])->toArray();

        $order = null;
        try {
            $order = $checkout->checkout([
            'client_uuid' => $clientUuid,
            'outlet_id' => (int) $request->outlet_id,
            'items' => $items,
            'currency' => strtoupper((string) ($request->input('currency') ?: \App\Services\CurrencyService::BASE)),
            'payments' => [['payment_method_id' => (int) $request->payment_method_id, 'amount' => (float) $request->paid_amount]],
            'customer_id' => is_numeric($request->customer_id) ? (int) $request->customer_id : null,
            'order_type' => $request->order_type,
            'order_notes' => $request->order_notes,
            'notes' => $request->notes,
            'voucher_code' => $request->voucher_code,
            'use_tax' => $request->boolean('use_tax', true),
            'deposit_amount' => (float) ($request->deposit_amount ?? 0),
            'is_installment' => (bool) ($request->is_installment ?? false),
            'installment_period' => $request->installment_period,
            'installment_count' => (int) ($request->installment_count ?? 1),
        ], (int) auth()->id());
        } catch (\Illuminate\Database\QueryException $e) {
            // Race: dua request paralel dengan uuid sama lolos cek di atas
            // bersamaan — kembalikan order yang sudah terbuat.
            if ($clientUuid && str_contains($e->getMessage(), 'client_uuid')) {
                $dup = Order::where('client_uuid', $clientUuid)->first();
                if ($dup) {
                    return response()->json([
                        'success' => true,
                        'duplicate' => true,
                        'id' => $dup->id,
                        'order_number' => $dup->order_number,
                        'queue_number' => $dup->queue_number,
                        'total' => $dup->total_amount,
                        'change' => $request->paid_amount - $dup->total_amount,
                    ]);
                }
            }
            throw $e;
        }

        $rate = (float) ($order->exchange_rate ?: 1);
        $paidBase = round((float) $request->paid_amount * $rate, 2);
        $changeBase = max(0, round($paidBase - (float) $order->total_amount, 2));

        return response()->json([
            'success' => true,
            'id' => $order->id,
            'order_number' => $order->order_number,
            'queue_number' => $order->queue_number,
            'total' => $order->total_amount,
            'currency' => $order->currency ?: 'IDR',
            'exchange_rate' => $rate,
            'paid_base' => $paidBase,
            'change' => $rate > 0 ? round($changeBase / $rate, 2) : 0.0,
            'change_base' => $changeBase,
        ]);
    }

    public function validateVoucher(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:100',
            'subtotal' => 'required|numeric|min:0',
        ]);

        $giftCard = GiftCard::where('code', trim((string) $request->code))->first();
        if (! $giftCard || ! $giftCard->isValid()) {
            return response()->json(['valid' => false, 'message' => 'Voucher tidak valid/kadaluarsa.'], 422);
        }

        $subtotal = (float) $request->subtotal;
        if ($subtotal < (float) $giftCard->min_purchase) {
            return response()->json(['valid' => false, 'message' => 'Minimal pembelian belum terpenuhi.'], 422);
        }

        $discount = $giftCard->type === 'discount_percent'
            ? round($subtotal * (float) $giftCard->value / 100, 2)
            : min((float) $giftCard->remaining_balance, $subtotal);

        return response()->json([
            'valid' => true,
            'code' => $giftCard->code,
            'type' => $giftCard->type,
            'discount' => $discount,
        ]);
    }

    public function display(Request $request): JsonResponse
    {
        // Scoping: display hanya menampilkan order dari outlet yang boleh
        // diakses user login. Outlet eksplisit yang bukan milik user → kosong.
        // Tanpa outlet_id, pakai outlet pertama yang accessible.
        $accessible = array_map('intval', $request->user()?->getAccessibleOutletIds() ?? []);
        $outletId = (int) $request->query('outlet_id');

        if ($outletId > 0 && ! in_array($outletId, $accessible, true)) {
            return response()->json(['items' => [], 'total' => 0, 'queue_number' => null]);
        }

        if ($outletId <= 0) {
            $outletId = (int) ($accessible[0] ?? 0);
        }

        if ($outletId <= 0) {
            return response()->json(['items' => [], 'total' => 0, 'queue_number' => null]);
        }

        $latest = Order::with(['orderItems.product', 'orderItems.productVariant', 'outlet'])
            ->excludeCancelled()
            ->whereDate('created_at', today())
            ->where('outlet_id', $outletId)
            ->latest()
            ->first();

        if (! $latest) {
            return response()->json(['items' => [], 'total' => 0, 'queue_number' => null]);
        }

        return response()->json([
            'order_id' => $latest->id,
            'queue_number' => $latest->queue_number,
            'total' => $latest->total_amount,
            'outlet_name' => $latest->outlet?->name,
            'items' => $latest->orderItems->map(fn ($i) => [
                'name' => $i->product?->name ?? '-',
                'variant' => $i->productVariant?->name,
                'qty' => $i->quantity,
                'price' => $i->unit_price,
                'subtotal' => $i->subtotal,
            ])->toArray(),
        ]);
    }
}
