<?php

namespace App\Services\Saas;

use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Workflow transfer stok: draft → requested → approved → in_transit → received → completed
 * (cancel hanya sebelum in_transit). Saldo gudang pusat & cabang tetap terpisah.
 */
class StockTransferService
{
    public function __construct(private InventoryService $inventory) {}

    public function createDraft(int $fromOutletId, int $toOutletId, array $items, int $userId, array $meta = []): StockTransfer
    {
        if ($fromOutletId === $toOutletId) {
            throw new InvalidArgumentException('Outlet asal dan tujuan harus berbeda.');
        }
        if ($items === []) {
            throw new InvalidArgumentException('Transfer harus memiliki minimal satu item.');
        }

        return DB::transaction(function () use ($fromOutletId, $toOutletId, $items, $userId, $meta) {
            $prefix = 'TRF-'.now()->format('Ymd').'-';
            $last = StockTransfer::where('transfer_number', 'like', $prefix.'%')->orderBy('transfer_number', 'desc')->value('transfer_number');
            $next = $last ? (int) substr($last, -4) + 1 : 1;
            $transfer = StockTransfer::create([
                'transfer_number' => $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT),
                'from_outlet_id' => $fromOutletId, 'to_outlet_id' => $toOutletId,
                'from_warehouse_id' => $meta['from_warehouse_id'] ?? null,
                'to_warehouse_id' => $meta['to_warehouse_id'] ?? null,
                'user_id' => $userId, 'status' => 'draft', 'notes' => $meta['notes'] ?? null,
            ]);
            foreach ($items as $item) {
                $qty = (float) ($item['quantity'] ?? 0);
                if ($qty <= 0) {
                    throw new InvalidArgumentException('Quantity item transfer harus > 0.');
                }
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->getKey(),
                    'product_id' => $item['product_id'], 'quantity' => $qty,
                ]);
            }

            return $transfer->load('stockTransferItems');
        });
    }

    public function request(StockTransfer $transfer, int $userId): StockTransfer
    {
        return $this->transition($transfer, ['draft'], [
            'status' => 'requested', 'requested_by' => $userId, 'requested_at' => now(),
        ]);
    }

    public function approve(StockTransfer $transfer, int $userId): StockTransfer
    {
        return $this->transition($transfer, ['requested'], [
            'status' => 'approved', 'approved_by' => $userId, 'approved_at' => now(),
        ]);
    }

    public function ship(StockTransfer $transfer, int $userId): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $transfer = StockTransfer::with('stockTransferItems')->lockForUpdate()->findOrFail($transfer->getKey());
            if ($transfer->status !== 'approved') {
                throw new InvalidArgumentException('Hanya transfer approved yang dapat dikirim.');
            }
            foreach ($transfer->stockTransferItems as $item) {
                $this->inventory->recordOut((int) $item->product_id, (int) $transfer->from_outlet_id, (float) $item->quantity, [
                    'warehouse_id' => $transfer->from_warehouse_id,
                    'movement_type' => 'transfer_out',
                    'reference_type' => 'stock_transfer', 'reference_id' => $transfer->getKey(),
                    'notes' => 'Transfer keluar '.$transfer->transfer_number,
                    'created_by' => $userId,
                ]);
            }
            $transfer->update(['status' => 'in_transit', 'in_transit_at' => now(), 'user_id' => $transfer->user_id ?: $userId]);

            return $transfer->fresh('stockTransferItems');
        });
    }

    /** @param array<int, array{product_id:int, received_quantity?:float}> $received */
    public function receive(StockTransfer $transfer, int $userId, array $received = [], ?string $discrepancyNotes = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId, $received, $discrepancyNotes) {
            $transfer = StockTransfer::with('stockTransferItems')->lockForUpdate()->findOrFail($transfer->getKey());
            if ($transfer->status !== 'in_transit') {
                throw new InvalidArgumentException('Hanya transfer in_transit yang dapat diterima.');
            }
            $receivedMap = [];
            foreach ($received as $row) {
                $receivedMap[(int) $row['product_id']] = (float) ($row['received_quantity'] ?? 0);
            }
            $discrepancy = [];
            foreach ($transfer->stockTransferItems as $item) {
                $qty = array_key_exists((int) $item->product_id, $receivedMap) ? $receivedMap[(int) $item->product_id] : (float) $item->quantity;
                if ($qty < 0) {
                    throw new InvalidArgumentException('Quantity diterima tidak boleh negatif.');
                }
                if ($qty > 0) {
                    $this->inventory->recordIn((int) $item->product_id, (int) $transfer->to_outlet_id, $qty, [
                        'warehouse_id' => $transfer->to_warehouse_id,
                        'movement_type' => 'transfer_in',
                        'reference_type' => 'stock_transfer', 'reference_id' => $transfer->getKey(),
                        'notes' => 'Transfer masuk '.$transfer->transfer_number,
                        'created_by' => $userId,
                    ]);
                }
                if (abs($qty - (float) $item->quantity) > 1e-9) {
                    $discrepancy[] = 'product#'.$item->product_id.': kirim '.$item->quantity.' diterima '.$qty;
                }
            }
            $notes = trim(($discrepancyNotes ?? '').' '.implode('; ', $discrepancy));
            $transfer->update([
                'status' => 'received', 'received_by' => $userId, 'received_at' => now(),
                'discrepancy_notes' => $notes !== '' ? $notes : $transfer->discrepancy_notes,
            ]);

            return $transfer->fresh('stockTransferItems');
        });
    }

    public function complete(StockTransfer $transfer, int $userId): StockTransfer
    {
        return $this->transition($transfer, ['received'], [
            'status' => 'completed', 'completed_at' => now(), 'received_by' => $transfer->received_by ?: $userId,
        ]);
    }

    public function cancel(StockTransfer $transfer, int $userId): StockTransfer
    {
        return $this->transition($transfer, ['draft', 'requested', 'approved'], [
            'status' => 'cancelled', 'notes' => trim(($transfer->notes ?? '').' [cancelled by '.$userId.']'),
        ]);
    }

    private function transition(StockTransfer $transfer, array $from, array $update): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $from, $update) {
            $fresh = StockTransfer::lockForUpdate()->findOrFail($transfer->getKey());
            if (! in_array($fresh->status, $from, true)) {
                throw new InvalidArgumentException('Status transfer '.$fresh->status.' tidak mengizinkan aksi ini.');
            }
            $fresh->update($update);

            return $fresh->fresh('stockTransferItems');
        });
    }
}
