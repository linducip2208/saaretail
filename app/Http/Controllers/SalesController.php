<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\ReturnItem;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CRUD Tillora untuk retur: penjualan (gate transaksi) dan supplier
 * (gate pembelian). Memakai logika domain model (kumulatif, applyReturn,
 * markReceived) — sama persis dengan API.
 */
class SalesController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    private function outlets()
    {
        return Outlet::where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    // ── Retur penjualan ───────────────────────────────────────────

    public function returnCreate(Request $request)
    {
        $this->need('create-transaksi');

        $order = null;
        if ($request->filled('order_id')) {
            $order = Order::with('orderItems.product')->find($request->integer('order_id'));
            if ($order) {
                $refunded = \App\Models\ReturnItem::whereHas('retur', fn ($q) => $q
                    ->where('order_id', $order->id)->where('status', 'completed'))
                    ->selectRaw('product_id, SUM(quantity) as qty')
                    ->groupBy('product_id')->pluck('qty', 'product_id');
                foreach ($order->items as $it) {
                    $it->refunded_qty = (int) ($refunded[$it->product_id] ?? 0);
                }
            }
        }

        return view('app.pages.sales-return-form', [
            'order' => $order,
            'orders' => Order::orderByDesc('id')->limit(200)->get(['id', 'order_number']),
        ]);
    }

    public function returnStore(Request $request)
    {
        $this->need('create-transaksi');

        $request->merge(['items' => collect($request->input('items', []))
            ->filter(fn ($r) => (int) ($r['quantity'] ?? 0) > 0)
            ->values()->all()]);

        $data = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        $order = Order::findOrFail($data['order_id']);
        Retur::assertCumulativeQty($order, collect($data['items'])->map(fn ($i) => [
            'product_id' => (int) $i['product_id'],
            'quantity' => (int) $i['quantity'],
        ])->all());

        $retur = DB::transaction(function () use ($data, $order) {
            $total = 0;
            foreach ($data['items'] as $i) {
                $price = $i['unit_price'] ?? (float) (OrderItem::where('order_id', $order->id)
                    ->where('product_id', $i['product_id'])->value('unit_price') ?? 0);
                $total += $price * $i['quantity'];
            }
            $retur = Retur::create([
                'order_id' => $order->id,
                'outlet_id' => $order->outlet_id,
                'user_id' => auth()->id(),
                'type' => 'customer_return',
                'total_amount' => $total,
                'reason' => $data['reason'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                $price = $i['unit_price'] ?? (float) (OrderItem::where('order_id', $order->id)
                    ->where('product_id', $i['product_id'])->value('unit_price') ?? 0);
                ReturnItem::create([
                    'return_id' => $retur->id,
                    'product_id' => $i['product_id'],
                    'quantity' => $i['quantity'],
                    'unit_price' => $price,
                    'subtotal' => $price * $i['quantity'],
                ]);
            }

            return $retur;
        });

        return redirect('/app/sales-returns')->with('success', "Retur {$retur->return_number} dibuat (pending).");
    }

    public function returnComplete(Retur $retur)
    {
        $this->need('edit-transaksi');
        abort_if($retur->status === 'completed', 422, 'Retur sudah selesai sebelumnya.');
        abort_if($retur->status !== 'pending', 422, 'Hanya retur pending yang bisa diselesaikan.');

        $retur->update(['status' => 'completed']);

        return redirect('/app/sales-returns')->with('success', "Retur {$retur->return_number} selesai (stok kembali + jurnal).");
    }

    public function returnDestroy(Retur $retur)
    {
        $this->need('delete-transaksi');
        abort_if($retur->status !== 'pending', 422, 'Hanya retur pending yang bisa dihapus.');

        DB::transaction(function () use ($retur) {
            $retur->returnItems()->delete();
            $retur->delete();
        });

        return redirect('/app/sales-returns')->with('success', 'Retur pending dihapus.');
    }

    // ── Retur supplier ────────────────────────────────────────────

    public function supplierReturnCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.sales-supplier-return-form', [
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => PurchaseOrder::orderByDesc('id')->limit(200)->get(['id', 'po_number', 'outlet_id']),
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function supplierReturnStore(Request $request)
    {
        $this->need('create-pembelian');

        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'outlet_id' => 'required|exists:outlets,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        $retur = DB::transaction(function () use ($data) {
            $total = collect($data['items'])->sum(fn ($i) => $i['unit_price'] * $i['quantity']);
            $retur = SupplierReturn::create([
                'return_number' => SupplierReturn::generateNumber(),
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'outlet_id' => $data['outlet_id'],
                'user_id' => auth()->id(),
                'total_amount' => $total,
                'status' => 'draft',
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                $retur->items()->create([
                    'product_id' => $i['product_id'],
                    'quantity' => $i['quantity'],
                    'unit_price' => $i['unit_price'],
                    'subtotal' => $i['unit_price'] * $i['quantity'],
                ]);
            }

            return $retur;
        });

        return redirect('/app/supplier-returns')->with('success', "Retur supplier {$retur->return_number} dibuat (draft).");
    }

    public function supplierReturnReceive(SupplierReturn $retur)
    {
        $this->need('edit-pembelian');

        $retur->markReceived();

        return redirect('/app/supplier-returns')->with('success', "Retur {$retur->return_number} diterima (stok berkurang).");
    }

    public function supplierReturnDestroy(SupplierReturn $retur)
    {
        $this->need('delete-pembelian');
        abort_if($retur->status !== 'draft', 422, 'Hanya retur draft yang bisa dihapus.');

        DB::transaction(function () use ($retur) {
            $retur->items()->delete();
            $retur->delete();
        });

        return redirect('/app/supplier-returns')->with('success', 'Retur draft dihapus.');
    }
}
