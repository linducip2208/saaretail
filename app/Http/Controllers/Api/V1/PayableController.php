<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\PayablePayment;
use App\Models\SupplierPayable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayableController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }
        $request->validate([
            'status' => 'nullable|string|max:30',
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
            'overdue' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1',
        ]);

        $query = SupplierPayable::with(['supplier', 'purchaseOrder'])->latest();
        // Hutang hanya via PO outlet-nya; orphan (tanpa PO) hanya untuk '*' (owner).
        if (! $request->user()->hasPermission('*')) {
            $ids = $this->outletIds($request);
            $query->whereHas('purchaseOrder', fn ($q) => $q->whereIn('outlet_id', $ids));
        }
        foreach (['status', 'supplier_id'] as $f) {
            if ($request->filled($f)) {
                $query->where($f, $request->input($f));
            }
        }
        if ($request->boolean('overdue')) {
            $query->where('due_date', '<', now()->toDateString())->where('status', '!=', 'paid');
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    /**
     * Laporan aging hutang supplier (PRD 3.4.4): bucket hari keterlambatan
     * berdasarkan `due_date`, nominal = sisa (total - terbayar).
     * Scope outlet sama dengan index (via PO); orphan hanya owner.
     */
    public function aging(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }

        $query = SupplierPayable::query()->where('status', '!=', 'paid');
        if (! $request->user()->hasPermission('*')) {
            $ids = $this->outletIds($request);
            $query->whereHas('purchaseOrder', fn ($q) => $q->whereIn('outlet_id', $ids));
        }

        $today = now()->startOfDay();
        $buckets = [
            'current' => ['label' => 'Belum jatuh tempo', 'count' => 0, 'amount' => 0.0],
            'd0_30' => ['label' => '0–30 hari', 'count' => 0, 'amount' => 0.0],
            'd31_60' => ['label' => '31–60 hari', 'count' => 0, 'amount' => 0.0],
            'd61_90' => ['label' => '61–90 hari', 'count' => 0, 'amount' => 0.0],
            'over_90' => ['label' => '> 90 hari', 'count' => 0, 'amount' => 0.0],
        ];
        $total = 0.0;

        foreach ($query->cursor() as $payable) {
            $remaining = max(0, (float) $payable->total_amount - (float) $payable->paid_amount);
            if ($remaining <= 0) {
                continue;
            }
            if (! $payable->due_date || $payable->due_date->startOfDay()->greaterThan($today)) {
                $key = 'current';
            } else {
                $days = $payable->due_date->startOfDay()->diffInDays($today);
                $key = $days <= 30 ? 'd0_30' : ($days <= 60 ? 'd31_60' : ($days <= 90 ? 'd61_90' : 'over_90'));
            }
            $buckets[$key]['count']++;
            $buckets[$key]['amount'] += $remaining;
            $total += $remaining;
        }

        foreach ($buckets as $k => $b) {
            $buckets[$k]['amount'] = round($b['amount'], 2);
        }

        return response()->json(['data' => $buckets, 'meta' => ['total_outstanding' => round($total, 2)]]);
    }

    public function pay(Request $request, SupplierPayable $supplierPayable): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:1000000000',
            'payment_method' => 'nullable|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'payment_date' => 'nullable|date',
        ]);

        // Jangan bayar hutang PO outlet lain.
        $poOutlet = $supplierPayable->purchaseOrder?->outlet_id;
        if (! $request->user()->hasPermission('*')
            && (! $poOutlet || ! in_array((int) $poOutlet, $this->outletIds($request), true))) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $remaining = (float) $supplierPayable->total_amount - (float) $supplierPayable->paid_amount;
        if ($data['amount'] > $remaining) {
            return response()->json(['message' => 'Nominal melebihi sisa hutang Rp ' . number_format($remaining, 0, ',', '.')], 422);
        }

        DB::transaction(function () use ($supplierPayable, $data) {
            PayablePayment::create([
                'supplier_payable_id' => $supplierPayable->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
            ]);
            $paid = (float) $supplierPayable->paid_amount + (float) $data['amount'];
            $supplierPayable->update([
                'paid_amount' => $paid,
                'status' => $paid >= (float) $supplierPayable->total_amount ? 'paid' : 'partial',
            ]);
        });

        return response()->json(['data' => $supplierPayable->fresh()]);
    }
}
