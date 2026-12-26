<?php

namespace App\Services;

use App\Models\GiftCard;
use App\Models\GiftCardUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use App\Scopes\OutletScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * Payload ternormalisasi:
     * [
     *   'outlet_id' => int (required),
     *   'items' => [['product_id'=>int,'product_variant_id'=>?int,'quantity'=>int,'discount_percent'=>float]],
     *   'payments' => [['payment_method_id'=>int,'amount'=>float]],
     *   'customer_id'=>?int,'employee_id'=>?int,
     *   'order_type'=>?string,'order_notes'=>?string,'notes'=>?string,
     *   'voucher_code'=>?string,'use_tax'=>bool,'deposit_amount'=>float,
     *   'is_installment'=>bool,'installment_period'=>?string,'installment_count'=>int,
     *   'serial_numbers'=> [product_id => [sn,...]] (opsional, atau per-item 'serial_numbers'=>[]),
     * ]
     */
    public function checkout(array $payload, int $userId): Order
    {
        $order = DB::transaction(function () use ($payload, $userId) {
            $outletId = (int) ($payload['outlet_id'] ?? 0);
            if ($outletId <= 0) {
                throw ValidationException::withMessages(['outlet_id' => 'Outlet wajib diisi.']);
            }
            // Kuota SaaS: tanpa konteks tenant (instalasi tunggal) lolos.
            if ($tenant = \App\Support\Saas\TenantContext::get()) {
                app(\App\Services\Saas\EntitlementService::class)->assertTransactionAllowed($tenant);
            }
            if (empty($payload['items']) || ! is_array($payload['items'])) {
                throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
            }
            // payments boleh kosong → order pending. Jika diisi harus array.
            $paymentsInput = $payload['payments'] ?? [];
            if (! is_array($paymentsInput)) {
                throw ValidationException::withMessages(['payments' => 'Pembayaran tidak valid.']);
            }

            $useTax = (bool) ($payload['use_tax'] ?? true);
            $taxPercent = $useTax ? (float) SystemSetting::getValue('tax_percent', '0') : 0.0;

            // 1. Kunci + validasi stok + ambil harga server
            $lines = [];
            $subtotal = 0.0;
            $discountTotal = 0.0;

            foreach ($payload['items'] as $idx => $raw) {
                $productId = (int) ($raw['product_id'] ?? 0);
                $variantId = isset($raw['product_variant_id']) && $raw['product_variant_id'] ? (int) $raw['product_variant_id'] : null;
                $qty = (int) ($raw['quantity'] ?? 0);
                $discPct = (float) ($raw['discount_percent'] ?? 0);

                if ($productId <= 0 || $qty < 1) {
                    throw ValidationException::withMessages(["items.$idx.quantity" => 'Item tidak valid.']);
                }
                if ($discPct < 0 || $discPct > 100) {
                    throw ValidationException::withMessages(["items.$idx.discount_percent" => 'Diskon 0-100%.']);
                }

                /** @var Product $product */
                // Produk harus milik outlet ini atau produk pusat (outlet_id null).
                // Global OutletScope dilepas: service memvalidasi outlet secara
                // eksplisit per payload dan tidak boleh tergantung sisa auth
                // ambient (guard cache / Octane / queue) yang bisa salah filter.
                $product = Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', $productId)
                    ->where(function ($q) use ($outletId) {
                        $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
                    })
                    ->lockForUpdate()->first();
                if (! $product || ! $product->active) {
                    throw ValidationException::withMessages(["items.$idx.product_id" => 'Produk tidak tersedia di outlet ini.']);
                }

                $variant = null;
                if ($variantId) {
                    $variant = ProductVariant::withoutGlobalScope(OutletScope::class)
                        ->where('id', $variantId)
                        ->where('product_id', $productId)
                        ->lockForUpdate()->first();
                    if (! $variant) {
                        throw ValidationException::withMessages(["items.$idx.product_variant_id" => 'Varian tidak valid.']);
                    }
                    if ((int) $variant->current_stock < $qty) {
                        throw ValidationException::withMessages(["items.$idx.quantity" => "Stok varian \"{$product->name} ({$variant->name})\" kurang (sisa {$variant->current_stock})."]);
                    }
                }

                // Stok induk selalu dicek (konsisten dengan PosController)
                $product->refresh();
                if ((int) $product->current_stock < $qty) {
                    throw ValidationException::withMessages(["items.$idx.quantity" => "Stok \"{$product->name}\" kurang (sisa {$product->current_stock})."]);
                }

                // Harga server — abaikan harga dari client (anti price-tampering)
                $unitPrice = app(\App\Services\ProductPriceResolver::class)->sellingPrice($product, $variant, $outletId);

                $lineSubtotal = $unitPrice * $qty;
                $lineDisc = round($lineSubtotal * $discPct / 100, 2);

                $subtotal += $lineSubtotal;
                $discountTotal += $lineDisc;

                // Validasi serial/IMEI
                $serials = $raw['serial_numbers'] ?? [];
                $this->assertSerials($product, $qty, is_array($serials) ? $serials : []);

                $lines[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discPct,
                    'discount_amount' => $lineDisc,
                    'subtotal' => $lineSubtotal - $lineDisc,
                    'serial_numbers' => is_array($serials) ? array_values($serials) : [],
                    'notes' => isset($raw['notes']) && is_string($raw['notes']) ? mb_substr(trim($raw['notes']), 0, 500) ?: null : null,
                ];
            }

            // 2. Promo otomatis (TERBAIK, tidak di-stack) + voucher (stack, cap subtotal)
            $promoLines = array_map(fn ($l) => [
                'product_id' => $l['product_id'],
                'quantity' => $l['quantity'],
                'unit_price' => $l['unit_price'],
                'subtotal' => $l['subtotal'],
            ], $lines);
            $promoDiscount = 0.0;
            $promoName = null;
            if (! ($payload['skip_promo'] ?? false)) {
                $best = (new PromoService)->bestDiscount($outletId, $subtotal - $discountTotal, $promoLines);
                $promoDiscount = (float) $best['discount'];
                $promoName = $best['promo']?->name;
            }

            $voucherDiscount = 0.0;
            $voucher = null;
            if (! empty($payload['voucher_code'])) {
                $resolved = $this->resolveVoucher((string) $payload['voucher_code'], $subtotal - $discountTotal - $promoDiscount);
                $voucher = $resolved['giftCard'];
                $voucherDiscount = $resolved['discount'];
            }

            $totalDiscount = min($subtotal, $discountTotal + $promoDiscount + $voucherDiscount);
            $taxable = max(0, $subtotal - $totalDiscount);
            $taxAmount = round($taxable * $taxPercent / 100, 2);
            $totalAmount = round($taxable + $taxAmount, 2);

            // Mata uang pembayaran (tender): default rupiah. Kurs selalu diambil
            // dari tabel exchange_rates server-side (anti manipulasi klien).
            $tenderCurrency = strtoupper(trim((string) ($payload['currency'] ?? CurrencyService::BASE))) ?: CurrencyService::BASE;
            if (! preg_match('/^[A-Z]{3}$/', $tenderCurrency)) {
                throw ValidationException::withMessages(['currency' => 'Kode mata uang tidak valid.']);
            }
            $exchangeRate = app(CurrencyService::class)->rate($tenderCurrency);
            if ($exchangeRate === null || $exchangeRate <= 0) {
                throw ValidationException::withMessages(['currency' => 'Kurs mata uang '.$tenderCurrency.' belum tersedia.']);
            }

            $payments = collect($paymentsInput)->map(function ($p) use ($exchangeRate) {
                $amount = (float) ($p['amount'] ?? 0);

                return [
                    'payment_method_id' => (int) ($p['payment_method_id'] ?? 0),
                    'amount' => $amount,
                    // Nominal yang disimpan di tabel payments selalu dalam rupiah (base).
                    'base_amount' => round($amount * $exchangeRate, 2),
                ];
            })->values();
            foreach ($payments as $p) {
                if ($p['payment_method_id'] <= 0 || $p['amount'] < 0) {
                    throw ValidationException::withMessages(['payments' => 'Pembayaran tidak valid.']);
                }
            }
            $totalPaid = (float) $payments->sum('base_amount');
            $deposit = (float) ($payload['deposit_amount'] ?? 0);
            $isPending = $payments->isEmpty() && $deposit <= 0; // QR self-order tanpa bayar

            // 3. Nomor antrian aman dalam transaksi (lock baris hari ini).
            // Scope global dilepas: filter outlet eksplisit di bawah.
            $todayCount = Order::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $outletId)
                ->whereDate('created_at', today())
                ->lockForUpdate()
                ->count();
            $queueNumber = str_pad($todayCount + 1, 3, '0', STR_PAD_LEFT);

            // 4. Nomor order unik (retry anti-collision)
            $orderNumber = $this->uniqueOrderNumber();

            $order = Order::create([
                'order_number' => $orderNumber,
                'client_uuid' => $payload['client_uuid'] ?? null,
                'customer_id' => $payload['customer_id'] ?? null,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'employee_id' => $payload['employee_id'] ?? null,
                'order_type' => $payload['order_type'] ?? SystemSetting::getDefaultOrderType(),
                'queue_number' => $queueNumber,
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $tenderCurrency,
                'exchange_rate' => $exchangeRate,
                'deposit_amount' => $deposit,
                'remaining_amount' => max(0, $totalAmount - $totalPaid - $deposit),
                'is_installment' => (bool) ($payload['is_installment'] ?? false),
                'installment_period' => $payload['installment_period'] ?? null,
                'installment_count' => (int) ($payload['installment_count'] ?? 1),
                'payment_status' => $isPending ? 'pending' : ((($totalPaid + $deposit) >= $totalAmount ? 'paid' : 'partial')),
                'order_status' => $isPending ? ($payload['order_status'] ?? 'pending') : 'completed',
                'order_notes' => $payload['order_notes'] ?? null,
                'notes' => trim(($promoName ? "[promo:$promoName] " : '').($payload['notes'] ?? '')),
            ]);

            // 5. Tulis item + kurangi stok + movement
            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $variant = $line['variant'];

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'],
                    'discount_amount' => $line['discount_amount'],
                    'subtotal' => $line['subtotal'],
                    'serial_number' => implode(',', $line['serial_numbers']),
                    'notes' => $line['notes'] ?? null,
                ]);

                // Tandai serial terjual
                $warrantyMonths = (int) ($product->warranty_months ?? 0);
                foreach ($line['serial_numbers'] as $sn) {
                    SerialNumber::where('product_id', $line['product_id'])
                        ->where('serial_number', $sn)
                        ->where('status', 'in_stock')
                        ->update([
                            'status' => 'sold',
                            'order_item_id' => $orderItem->id,
                            'outlet_id' => $outletId,
                            'warranty_expires_at' => $warrantyMonths > 0
                                ? now()->addMonths($warrantyMonths)->toDateString()
                                : null,
                        ]);
                }

                // Kurangi varian (jika ada) DAN induk — konsisten, anti inflasi/deflasi
                if ($variant) {
                    $variant->decrement('current_stock', $line['quantity']);
                }
                $product->decrement('current_stock', $line['quantity']);

                StockMovement::create([
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'outlet_id' => $outletId,
                    'type' => 'out',
                    'quantity' => $line['quantity'],
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'notes' => 'Penjualan #'.$order->order_number,
                ]);
            }

            // 6. Voucher usage
            if ($voucher) {
                GiftCardUsage::create([
                    'gift_card_id' => $voucher->id,
                    'order_id' => $order->id,
                    'amount_used' => $voucherDiscount,
                ]);
                if ($voucher->type === 'nominal') {
                    $voucher->decrement('remaining_balance', $voucherDiscount);
                }
                $voucher->increment('used_count');
                if ($voucher->used_count >= $voucher->max_usage) {
                    $voucher->update(['status' => 'used']);
                }
            }

            // 7. Payments
            foreach ($payments as $idx => $p) {
                Payment::create([
                    'order_id' => $order->id,
                    'payment_method_id' => $p['payment_method_id'],
                    'amount' => $p['base_amount'],
                    'split_index' => $idx,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
            }

            return $order->fresh();
        });

        // Event bus dipanggil setelah transaksi komit agar item/payment lengkap
        // dan transaksi yang gagal tidak menghasilkan event konsolidasi.
        app(\App\Services\Saas\ProductEventPublisher::class)
            ->publishOrderSaleAfterCommit((int) $order->getKey());

        return $order;
    }

    /**
     * Split order: pindahkan sebagian item ke order baru (split bill).
     * $moves = [['order_item_id'=>int,'quantity'=>int], ...]
     *
     * Induk DIKURANGI (item + total) agar laporan tidak double-count;
     * anak mendapat porsi pro-rata diskon header + pajak. Jurnal:
     * anak auto-post via event, porsi pindah dibalik dari induk via
     * postOrderSplit — total ledger tidak berubah.
     */
    public function splitBill(Order $order, array $moves, int $userId, array $payments = []): Order
    {
        return DB::transaction(function () use ($order, $moves, $userId, $payments) {
            // Kunci baris induk (anti-race antar split paralel) + baca ulang.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->loadMissing('orderItems');
            $moveMap = collect($moves)->keyBy('order_item_id');

            if ($moveMap->isEmpty()) {
                throw ValidationException::withMessages(['splits' => 'Item split wajib diisi.']);
            }

            // Hanya order aktif yang bisa di-split (batal/kadaluarsa tidak).
            if (in_array($order->order_status, ['cancelled', 'refunded', 'void'], true)) {
                throw ValidationException::withMessages(['splits' => 'Order ini sudah tidak aktif.']);
            }

            // Otorisasi outlet di level service (tidak hanya mengandalkan caller).
            $user = \App\Models\User::find($userId);
            if ($user && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
                throw ValidationException::withMessages(['splits' => 'Anda tidak memiliki akses ke outlet ini.']);
            }

            // Semua item harus milik order ini (anti IDOR lintas order).
            $foreign = $moveMap->keys()->diff($order->orderItems->pluck('id'));
            if ($foreign->isNotEmpty()) {
                throw ValidationException::withMessages(['splits' => 'Item split tidak valid untuk order ini.']);
            }

            $parentSubtotal = (float) $order->subtotal;
            if ($parentSubtotal <= 0) {
                throw ValidationException::withMessages(['splits' => 'Order tidak bisa di-split.']);
            }

            // Porsi pindah per item: subtotal baris bersifat NET (unit×qty−diskon
            // baris), pola yang sama dipakai checkout. Diskon header di luar
            // diskon baris (promo/voucher) dibagi pro-rata nilai bruto.
            $itemDiscountTotal = (float) $order->orderItems->sum('discount_amount');
            $headerExtra = max(0, (float) ($order->discount_amount ?? 0) - $itemDiscountTotal);
            $childLines = [];
            $childGross = 0.0;
            $childItemDiscount = 0.0;
            foreach ($order->orderItems as $item) {
                $move = $moveMap->get($item->id);
                if (! $move) {
                    continue;
                }
                $qty = (int) ($move['quantity'] ?? 0);
                if ($qty < 1 || $qty > $item->quantity) {
                    throw ValidationException::withMessages(['splits' => "Qty split item #{$item->id} tidak valid."]);
                }
                $ratio = $qty / $item->quantity;
                $movedGross = round((float) $item->unit_price * $qty, 2);
                $movedDiscount = round((float) $item->discount_amount * $ratio, 2);
                $movedSubtotal = round($movedGross - $movedDiscount, 2);
                $childGross += $movedGross;
                $childItemDiscount += $movedDiscount;
                $childLines[] = [
                    'item' => $item,
                    'quantity' => $qty,
                    'discount_amount' => $movedDiscount,
                    'subtotal' => $movedSubtotal,
                ];
            }

            if ($childGross <= 0) {
                throw ValidationException::withMessages(['splits' => 'Total split harus > 0.']);
            }

            // Porsi header (diskon promo/voucher + pajak) pro-rata bruto.
            $headerRatio = min(1, $childGross / $parentSubtotal);
            $childDiscount = round($childItemDiscount + $headerExtra * $headerRatio, 2);
            $childTax = round((float) ($order->tax_amount ?? 0) * $headerRatio, 2);
            $childSubtotal = round($childGross - $childItemDiscount, 2);
            $childTotal = round($childGross - $childDiscount + $childTax, 2);

            $child = Order::create([
                'order_number' => $this->uniqueOrderNumber(),
                'parent_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'outlet_id' => $order->outlet_id,
                'user_id' => $userId,
                'order_type' => $order->order_type,
                'queue_number' => $order->queue_number.'-S',
                'subtotal' => $childGross,
                'discount_amount' => $childDiscount,
                'tax_amount' => $childTax,
                'total_amount' => $childTotal,
                'currency' => $order->currency ?? CurrencyService::BASE,
                'exchange_rate' => $order->exchange_rate ?? 1,
                'deposit_amount' => 0,
                'remaining_amount' => $childTotal,
                'payment_status' => 'pending',
                'order_status' => 'completed',
                'notes' => 'Split dari #'.$order->order_number,
            ]);

            foreach ($childLines as $line) {
                /** @var \App\Models\OrderItem $item */
                $item = $line['item'];
                OrderItem::create([
                    'order_id' => $child->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'discount_amount' => $line['discount_amount'],
                    'subtotal' => $line['subtotal'],
                    'notes' => $item->notes,
                ]);

                // Kurangi induk; hapus baris yang pindah seluruhnya.
                $restQty = $item->quantity - $line['quantity'];
                if ($restQty <= 0) {
                    $item->delete();
                } else {
                    $item->update([
                        'quantity' => $restQty,
                        'discount_amount' => round((float) $item->discount_amount - $line['discount_amount'], 2),
                        'subtotal' => round((float) $item->subtotal - $line['subtotal'], 2),
                    ]);
                }
            }

            // Total induk = total lama − porsi anak (eksak, tanpa drift).
            $paidStatuses = ['success', 'confirmed', 'completed'];
            $paidSoFar = (float) $order->payments()->whereIn('status', $paidStatuses)->sum('amount')
                + (float) ($order->deposit_amount ?? 0);
            $parentTotal = round((float) $order->total_amount - $childTotal, 2);
            $order->update([
                'subtotal' => round($parentSubtotal - $childGross, 2),
                'discount_amount' => round((float) ($order->discount_amount ?? 0) - $childDiscount, 2),
                'tax_amount' => round((float) ($order->tax_amount ?? 0) - $childTax, 2),
                'total_amount' => $parentTotal,
                'remaining_amount' => max(0, round($parentTotal - $paidSoFar, 2)),
                'payment_status' => $paidSoFar >= $parentTotal ? 'paid' : ($paidSoFar > 0 ? 'partial' : $order->payment_status),
            ]);

            // Jurnal penyeimbang porsi pindah (anak sudah auto-post via event).
            JournalService::postOrderSplit($child->fresh('orderItems.product'));

            $paid = 0;
            foreach ($payments as $idx => $p) {
                Payment::create([
                    'order_id' => $child->id,
                    'payment_method_id' => (int) $p['payment_method_id'],
                    'amount' => (float) $p['amount'],
                    'split_index' => $idx,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
                $paid += (float) $p['amount'];
            }
            $child->update([
                'payment_status' => $paid >= $childTotal ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
                'remaining_amount' => max(0, round($childTotal - $paid, 2)),
            ]);

            return $child->fresh();
        });
    }

    protected function uniqueOrderNumber(): string
    {
        do {
            $number = 'ORD-'.date('Ymd-His').'-'.strtoupper(Str::random(4));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    protected function assertSerials(Product $product, int $qty, array $serials): void
    {
        $tracking = $product->serial_tracking ?? 'none';
        if ($tracking === 'none') {
            return;
        }
        if ($tracking === 'required' && count($serials) !== $qty) {
            throw ValidationException::withMessages([
                'items' => "IMEI wajib lengkap untuk \"{$product->name}\" (jumlah {$qty}).",
            ]);
        }
        if ($tracking === 'optional' && count($serials) > 0 && count($serials) !== $qty) {
            throw ValidationException::withMessages([
                'items' => "Jumlah IMEI \"{$product->name}\" harus sama dengan qty ({$qty}).",
            ]);
        }
        foreach ($serials as $sn) {
            $exists = SerialNumber::where('product_id', $product->id)
                ->where('serial_number', $sn)
                ->where('status', 'in_stock')
                ->exists();
            if (! $exists) {
                throw ValidationException::withMessages([
                    'items' => "IMEI \"{$sn}\" tidak tersedia.",
                ]);
            }
        }
    }

    protected function resolveVoucher(string $code, float $subtotal): array
    {
        $giftCard = GiftCard::where('code', trim($code))->first();
        if (! $giftCard || ! $giftCard->isValid()) {
            throw ValidationException::withMessages(['voucher_code' => 'Voucher tidak valid/kadaluarsa.']);
        }
        if ($subtotal < (float) $giftCard->min_purchase) {
            throw ValidationException::withMessages(['voucher_code' => 'Minimal pembelian Rp '.number_format((float) $giftCard->min_purchase, 0, ',', '.')]);
        }
        $discount = $giftCard->type === 'discount_percent'
            ? round($subtotal * (float) $giftCard->value / 100, 2)
            : min((float) $giftCard->remaining_balance, $subtotal);

        return ['giftCard' => $giftCard, 'discount' => $discount];
    }
}
