<?php

namespace App\Services\Saas;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan inventory dari ledger tenant (stock_balances + stock_movements + stock_transfers).
 * Semua query mengikuti allowedOutletIds (scope user backend).
 */
class InventoryReportService
{
    private function tableExists(string $table): bool
    {
        try {
            return DB::connection()->getSchemaBuilder()->hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    private function balances(?array $allowedOutletIds, ?int $productId = null, ?string $outletId = null, ?int $warehouseId = null): Collection
    {
        if (! $this->tableExists('stock_balances')) {
            return collect();
        }
        $allowed = $allowedOutletIds === null ? null : array_map('strval', $allowedOutletIds);

        return StockBalance::with(['outlet', 'warehouse', 'product'])
            ->when($allowed !== null, fn ($q) => $q->whereIn('outlet_id', $allowed ?: [0]))
            ->when($outletId, fn ($q) => $q->where('outlet_id', (int) $outletId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('outlet_id')->orderBy('product_id')->get();
    }

    private function value(StockBalance $b): float
    {
        $cost = (float) ($b->product?->cost_price ?? 0);

        return round((float) $b->quantity * $cost, 2);
    }

    public function stockBalance(?array $allowed, ?int $productId = null, ?string $outletId = null, ?int $warehouseId = null): array
    {
        $rows = $this->balances($allowed, $productId, $outletId, $warehouseId)->map(fn ($b) => [
            $b->outlet?->name ?? ('Outlet '.$b->outlet_id),
            $b->warehouse?->name ?? 'Tanpa Gudang',
            $b->product?->name ?? ('Produk #'.$b->product_id),
            $b->batch_number ?: '-',
            $b->expired_date?->toDateString() ?? '-',
            (float) $b->quantity,
            (float) ($b->product?->cost_price ?? 0),
            $this->value($b),
        ])->all();

        return ['columns' => ['Outlet', 'Gudang', 'Produk', 'Batch', 'Expired', 'Quantity', 'Cost', 'Nilai'], 'rows' => $rows, 'numeric' => [5, 6, 7]];
    }

    public function stockMovement(?array $allowed, ?int $productId = null, ?string $outletId = null, ?int $warehouseId = null): array
    {
        if (! $this->tableExists('stock_movements')) {
            return ['columns' => ['Tanggal', 'Outlet', 'Gudang', 'Produk', 'Tipe', 'Movement', 'Qty', 'Unit', 'Referensi', 'Alasan'], 'rows' => [], 'numeric' => [6]];
        }
        $allowedInt = $allowed === null ? null : array_map('intval', $allowed);
        $rows = StockMovement::with(['product', 'outlet'])
            ->when($allowedInt !== null, fn ($q) => $q->whereIn('outlet_id', $allowedInt ?: [0]))
            ->when($outletId, fn ($q) => $q->where('outlet_id', (int) $outletId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest('id')->limit(500)->get()
            ->load('warehouse')
            ->map(fn ($m) => [
                $m->created_at?->toDateTimeString(),
                $m->outlet?->name ?? ('Outlet '.$m->outlet_id),
                $m->warehouse?->name ?? 'Tanpa Gudang',
                $m->product?->name ?? ('Produk #'.$m->product_id),
                $m->type,
                $m->movement_type ?? '-',
                (int) $m->quantity,
                $m->unit ?? '-',
                trim(($m->reference_type ?? '').'#'.($m->reference_id ?? '')),
                $m->reason ?? $m->notes ?? '-',
            ])->all();

        return ['columns' => ['Tanggal', 'Outlet', 'Gudang', 'Produk', 'Tipe', 'Movement', 'Qty', 'Unit', 'Referensi', 'Alasan'], 'rows' => $rows, 'numeric' => [6]];
    }

    public function stockTransfer(?array $allowed): array
    {
        if (! $this->tableExists('stock_transfers')) {
            return ['columns' => ['Nomor', 'Dari Outlet', 'Ke Outlet', 'Status', 'Items', 'Discrepancy', 'Dibuat'], 'rows' => [], 'numeric' => []];
        }
        $allowedInt = $allowed === null ? null : array_map('intval', $allowed);
        $rows = StockTransfer::with(['fromOutlet', 'toOutlet', 'stockTransferItems'])
            ->when($allowedInt !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('from_outlet_id', $allowedInt ?: [0])->orWhereIn('to_outlet_id', $allowedInt ?: [0])))
            ->latest('id')->limit(300)->get()->map(fn ($t) => [
                $t->transfer_number,
                $t->fromOutlet?->name ?? ('Outlet '.$t->from_outlet_id),
                $t->toOutlet?->name ?? ('Outlet '.$t->to_outlet_id),
                $t->status,
                $t->stockTransferItems->map(fn ($i) => '#'.$i->product_id.':'.$i->quantity)->implode(', '),
                $t->discrepancy_notes ?: '-',
                $t->created_at?->toDateTimeString(),
            ])->all();

        return ['columns' => ['Nomor', 'Dari Outlet', 'Ke Outlet', 'Status', 'Items', 'Discrepancy', 'Dibuat'], 'rows' => $rows, 'numeric' => []];
    }

    public function lowStock(?array $allowed, float $threshold = 5.0): array
    {
        $base = $this->stockBalance($allowed);
        $rows = array_values(array_filter($base['rows'], fn ($r) => (float) $r[5] <= $threshold));

        return ['columns' => $base['columns'], 'rows' => $rows, 'numeric' => $base['numeric'], 'threshold' => $threshold];
    }

    public function stockCard(?array $allowed, ?int $productId = null): array
    {
        return $this->stockMovement($allowed, $productId);
    }

    public function stockAdjustment(?array $allowed, ?int $productId = null, ?string $outletId = null, ?int $warehouseId = null): array
    {
        if (! $this->tableExists('stock_movements')) {
            return ['columns' => ['Tanggal', 'Outlet', 'Gudang', 'Produk', 'Tipe', 'Movement', 'Qty', 'Alasan'], 'rows' => [], 'numeric' => [6]];
        }
        $allowedInt = $allowed === null ? null : array_map('intval', $allowed);
        $rows = StockMovement::with(['product', 'outlet', 'warehouse'])
            ->whereIn('movement_type', ['adjustment', 'stock_opname', 'waste', 'expired_stock'])
            ->when($allowedInt !== null, fn ($q) => $q->whereIn('outlet_id', $allowedInt ?: [0]))
            ->when($outletId, fn ($q) => $q->where('outlet_id', (int) $outletId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest('id')->limit(500)->get()->map(fn ($m) => [
                $m->created_at?->toDateTimeString(),
                $m->outlet?->name ?? ('Outlet '.$m->outlet_id),
                $m->warehouse?->name ?? 'Tanpa Gudang',
                $m->product?->name ?? ('Produk #'.$m->product_id),
                $m->type, $m->movement_type, (int) $m->quantity, $m->reason ?? $m->notes ?? '-',
            ])->all();

        return ['columns' => ['Tanggal', 'Outlet', 'Gudang', 'Produk', 'Tipe', 'Movement', 'Qty', 'Alasan'], 'rows' => $rows, 'numeric' => [6]];
    }

    public function stockOpnameReport(?array $allowed): array
    {
        if (! $this->tableExists('stock_opnames')) {
            return ['columns' => ['Nomor', 'Outlet', 'Status', 'Jumlah Item', 'Catatan', 'Tanggal'], 'rows' => [], 'numeric' => [3]];
        }
        $allowedInt = $allowed === null ? null : array_map('intval', $allowed);
        $rows = \App\Models\StockOpname::with(['outlet', 'stockOpnameItems'])
            ->when($allowedInt !== null, fn ($q) => $q->whereIn('outlet_id', $allowedInt ?: [0]))
            ->latest('id')->limit(300)->get()->map(fn ($o) => [
                $o->opname_number, $o->outlet?->name ?? ('Outlet '.$o->outlet_id), $o->status,
                $o->stockOpnameItems->count(), $o->notes ?: '-', $o->created_at?->toDateTimeString(),
            ])->all();

        return ['columns' => ['Nomor', 'Outlet', 'Status', 'Jumlah Item', 'Catatan', 'Tanggal'], 'rows' => $rows, 'numeric' => [3]];
    }

    public function batchReport(?array $allowed, ?int $productId = null, ?string $outletId = null, ?int $warehouseId = null): array
    {
        $balances = $this->balances($allowed, $productId, $outletId, $warehouseId)
            ->filter(fn ($b) => filled($b->batch_number));
        $rows = $balances->map(fn ($b) => [
            $b->product?->name ?? ('Produk #'.$b->product_id),
            $b->batch_number,
            $b->expired_date?->toDateString() ?? '-',
            $b->outlet?->name ?? ('Outlet '.$b->outlet_id),
            $b->warehouse?->name ?? 'Tanpa Gudang',
            (float) $b->quantity,
            $this->value($b),
        ])->values()->all();

        return ['columns' => ['Produk', 'Batch', 'Expired', 'Outlet', 'Gudang', 'Quantity', 'Nilai'], 'rows' => $rows, 'numeric' => [5, 6]];
    }

    public function valuation(?array $allowed, ?int $productId = null, ?string $outletId = null, ?int $warehouseId = null): array
    {
        $balances = $this->balances($allowed, $productId, $outletId, $warehouseId);
        $rows = $balances->groupBy(fn ($b) => $b->product_id.'|'.$b->outlet_id.'|'.($b->warehouse_id ?? '0'))
            ->map(function ($group) {
                $first = $group->first();
                $qty = (float) $group->sum('quantity');
                $cost = (float) ($first->product?->cost_price ?? 0);

                return [
                    $first->product?->name ?? ('Produk #'.$first->product_id),
                    $first->outlet?->name ?? ('Outlet '.$first->outlet_id),
                    $first->warehouse?->name ?? 'Tanpa Gudang',
                    $qty, $cost, round($qty * $cost, 2),
                ];
            })->values()->all();

        return ['columns' => ['Produk', 'Outlet', 'Gudang', 'Quantity', 'Avg Cost', 'Nilai Persediaan'], 'rows' => $rows, 'numeric' => [3, 4, 5]];
    }

    public function expiredStock(?array $allowed): array
    {
        $today = now()->toDateString();
        $balances = $this->balances($allowed)->filter(fn ($b) => $b->expired_date && $b->expired_date->toDateString() <= $today);
        $rows = $balances->map(fn ($b) => [
            $b->product?->name ?? ('Produk #'.$b->product_id),
            $b->batch_number ?: '-',
            $b->expired_date?->toDateString(),
            $b->outlet?->name ?? ('Outlet '.$b->outlet_id),
            $b->warehouse?->name ?? 'Tanpa Gudang',
            (float) $b->quantity,
        ])->values()->all();

        return ['columns' => ['Produk', 'Batch', 'Expired', 'Outlet', 'Gudang', 'Quantity'], 'rows' => $rows, 'numeric' => [5]];
    }

    public function warehouseReport(?array $allowed): array
    {
        $balances = $this->balances($allowed);
        $rows = $balances->groupBy(fn ($b) => $b->outlet_id.'|'.($b->warehouse_id ?? '0'))
            ->map(function ($group) {
                $first = $group->first();
                $qty = (float) $group->sum('quantity');
                $val = round($group->sum(fn ($b) => $this->value($b)), 2);

                return [
                    $first->outlet?->name ?? ('Outlet '.$first->outlet_id),
                    $first->warehouse?->name ?? 'Tanpa Gudang',
                    $first->warehouse?->type ?? '-',
                    $group->count(),
                    $qty,
                    $val,
                ];
            })->values()->all();

        return ['columns' => ['Outlet', 'Gudang/Area', 'Tipe', 'Jumlah SKU', 'Total Quantity', 'Nilai Persediaan'], 'rows' => $rows, 'numeric' => [3, 4, 5]];
    }

    public function branchStockComparison(?array $allowed, ?int $productId = null): array
    {
        $balances = $this->balances($allowed, $productId);
        $rows = $balances->groupBy(fn ($b) => $b->outlet_id.'|'.$b->product_id)
            ->map(function ($group) {
                $first = $group->first();
                $qty = (float) $group->sum('quantity');

                return [
                    $first->outlet?->name ?? ('Outlet '.$first->outlet_id),
                    $first->product?->name ?? ('Produk #'.$first->product_id),
                    $qty,
                    round($qty * (float) ($first->product?->cost_price ?? 0), 2),
                ];
            })->values()->all();

        return ['columns' => ['Outlet', 'Produk', 'Quantity', 'Nilai Persediaan'], 'rows' => $rows, 'numeric' => [2, 3]];
    }
}
