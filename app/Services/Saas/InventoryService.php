<?php

namespace App\Services\Saas;

use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Inventory ledger engine: semua perubahan stok wajib lewat movement + saldo
 * per (outlet, warehouse, product/variant, batch). Transaksi DB + cegah stok negatif.
 */
class InventoryService
{
    public const MOVEMENT_TYPES = [
        'purchase_receipt', 'sales_issue', 'sales_return', 'purchase_return',
        'transfer_out', 'transfer_in', 'adjustment', 'stock_opname',
        'production_consumption', 'waste', 'expired_stock', 'opening_balance',
    ];

    public function recordIn(int $productId, int $outletId, float $quantity, array $meta = []): StockMovement
    {
        return $this->record('in', $productId, $outletId, $quantity, $meta);
    }

    public function recordOut(int $productId, int $outletId, float $quantity, array $meta = [], bool $allowNegative = false): StockMovement
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Quantity keluar tidak boleh negatif.');
        }
        if (! $allowNegative) {
            $variantId = isset($meta['product_variant_id']) ? (int) $meta['product_variant_id'] : null;
            $warehouseId = isset($meta['warehouse_id']) ? (int) $meta['warehouse_id'] : null;
            $batch = $meta['batch_number'] ?? null;
            if ($batch !== null) {
                $available = $this->balance($productId, $outletId, $warehouseId, $variantId, $batch);
            } else {
                $available = (float) StockBalance::query()
                    ->where('product_id', $productId)->where('outlet_id', $outletId)
                    ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId), fn ($q) => $q->whereNull('warehouse_id'))
                    ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId), fn ($q) => $q->whereNull('product_variant_id'))
                    ->where('quantity', '>', 0)->sum('quantity');
            }
            if ($available + 1e-9 < $quantity) {
                throw new InvalidArgumentException('Stok tidak mencukupi: tersedia '.$available.', diminta '.$quantity.'.');
            }
        }

        return $this->record('out', $productId, $outletId, $quantity, $meta);
    }

    /**
     * @param array{warehouse_id?:?int, product_variant_id?:?int, batch_number?:?string, expired_date?:?string,
     *   movement_type?:?string, reference_type?:?string, reference_id?:?int, notes?:?string, reason?:?string,
     *   unit?:?string, created_by?:?int, allow_negative?:bool} $meta
     */
    public function record(string $direction, int $productId, int $outletId, float $quantity, array $meta = []): StockMovement
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Quantity tidak boleh negatif.');
        }
        $delta = $direction === 'out' ? -abs($quantity) : abs($quantity);
        $movementType = $meta['movement_type'] ?? ($direction === 'out' ? 'sales_issue' : 'opening_balance');
        if (! in_array($movementType, self::MOVEMENT_TYPES, true)) {
            throw new InvalidArgumentException('Movement type tidak valid: '.$movementType);
        }
        $batch = $meta['batch_number'] ?? null;

        return DB::transaction(function () use ($direction, $delta, $productId, $outletId, $quantity, $meta, $movementType, $batch) {
            $variantId = isset($meta['product_variant_id']) ? (int) $meta['product_variant_id'] : null;
            $warehouseId = isset($meta['warehouse_id']) ? (int) $meta['warehouse_id'] : null;

            $baseQuery = fn () => StockBalance::query()
                ->where('outlet_id', $outletId)
                ->where('product_id', $productId)
                ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId), fn ($q) => $q->whereNull('warehouse_id'))
                ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId), fn ($q) => $q->whereNull('product_variant_id'));

            if ($direction === 'out' && $batch === null) {
                // Keluar tanpa batch eksplisit: konsumsi saldo lintas batch (FEFO: expired terdekat dulu).
                $balances = $baseQuery()->where('quantity', '>', 0)->orderByRaw('expired_date IS NULL, expired_date ASC')->lockForUpdate()->get();
                $available = (float) $balances->sum('quantity');
                if ($available + 1e-9 < $quantity) {
                    throw new InvalidArgumentException('Stok tidak mencukupi: tersedia '.$available.', diminta '.$quantity.'.');
                }
                $remaining = abs($quantity);
                foreach ($balances as $bal) {
                    if ($remaining <= 1e-9) {
                        break;
                    }
                    $take = min($remaining, (float) $bal->quantity);
                    $bal->quantity = round((float) $bal->quantity - $take, 2);
                    $bal->save();
                    $remaining -= $take;
                }
            } else {
                $query = $baseQuery()
                    ->when($batch !== null, fn ($q) => $q->where('batch_number', $batch), fn ($q) => $q->whereNull('batch_number'));
                $balance = $query->lockForUpdate()->first();
                if (! $balance) {
                    $balance = new StockBalance([
                        'outlet_id' => $outletId, 'warehouse_id' => $warehouseId,
                        'product_id' => $productId, 'product_variant_id' => $variantId,
                        'batch_number' => $batch, 'expired_date' => $meta['expired_date'] ?? null, 'quantity' => 0,
                    ]);
                }
                $newQty = (float) $balance->quantity + $delta;
                if ($newQty < -1e-9) {
                    throw new InvalidArgumentException('Stok tidak mencukupi.');
                }
                $balance->quantity = round($newQty, 2);
                if (! empty($meta['expired_date'])) {
                    $balance->expired_date = $meta['expired_date'];
                }
                $balance->save();
            }

            $movement = StockMovement::create([
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'outlet_id' => $outletId,
                'warehouse_id' => $warehouseId,
                'type' => $direction,
                'movement_type' => $movementType,
                'quantity' => (int) round($quantity),
                'unit' => $meta['unit'] ?? null,
                'reference_type' => $meta['reference_type'] ?? null,
                'reference_id' => $meta['reference_id'] ?? null,
                'notes' => $meta['notes'] ?? null,
                'reason' => $meta['reason'] ?? null,
                'created_by' => $meta['created_by'] ?? auth()->id(),
                'batch_number' => $batch,
                'expired_date' => $meta['expired_date'] ?? null,
            ]);

            // Sinkronkan ringkasan legacy products.current_stock (total semua outlet) untuk kompatibilitas POS Retail.
            $product = Product::find($productId);
            if ($product) {
                $product->current_stock = (int) round((float) StockBalance::where('product_id', $productId)->sum('quantity'));
                $product->saveQuietly();
            }

            return $movement;
        });
    }

    public function balance(int $productId, int $outletId, ?int $warehouseId = null, ?int $variantId = null, ?string $batch = null): float
    {
        return (float) StockBalance::query()
            ->where('product_id', $productId)->where('outlet_id', $outletId)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId), fn ($q) => $q->whereNull('warehouse_id'))
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId), fn ($q) => $q->whereNull('product_variant_id'))
            ->when($batch !== null, fn ($q) => $q->where('batch_number', $batch), fn ($q) => $q->whereNull('batch_number'))
            ->value('quantity') ?? 0;
    }

    /** @return array<int, float> outlet_id => qty */
    public function branchStock(int $productId): array
    {
        return StockBalance::where('product_id', $productId)
            ->selectRaw('outlet_id, SUM(quantity) as qty')
            ->groupBy('outlet_id')->pluck('qty', 'outlet_id')
            ->map(fn ($v) => (float) $v)->all();
    }

    public function companyStock(int $productId): float
    {
        return (float) StockBalance::where('product_id', $productId)->sum('quantity');
    }

    public function lowStock(int $threshold = 5): \Illuminate\Support\Collection
    {
        return StockBalance::with(['product', 'outlet', 'warehouse'])
            ->get()->filter(fn ($b) => (float) $b->quantity <= $threshold)->values();
    }
}
