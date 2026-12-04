<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AssemblyOrder;
use App\Models\BinLocation;
use App\Models\Consignment;
use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\RawMaterial;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\SupplierContract;
use App\Models\SupplierRating;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\Models\WriteOff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CRUD Tillora untuk modul Supply/Pembelian: permintaan pembelian,
 * kontrak supplier, rating supplier, konsinyasi. Gate: *-pembelian.
 * Inventori produksi (bahan baku, perakitan, bin, seri, konversi)
 * menyusul di controller yang sama dengan gate *-inventori.
 */
class SupplyController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    private function outlets()
    {
        return Outlet::where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    // ── Permintaan pembelian ──────────────────────────────────────

    public function prCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-pr-form', [
            'pr' => new PurchaseRequisition(['status' => 'draft', 'date_needed' => now()->addDays(3)]),
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'current_stock']),
        ]);
    }

    private function prData(Request $request): array
    {
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'date_needed' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1|max:999999',
            'items.*.reason' => 'nullable|string|max:255',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        $items = collect($data['items'])
            ->filter(fn ($r) => ! empty($r['product_id']) && (float) ($r['quantity'] ?? 0) > 0)
            ->values();
        abort_if($items->isEmpty(), 422, 'Minimal 1 baris barang yang valid.');

        return [
            'header' => [
                'outlet_id' => $data['outlet_id'],
                'date_needed' => $data['date_needed'],
                'notes' => $data['notes'] ?? null,
            ],
            'items' => $items->map(fn ($r) => [
                'product_id' => (int) $r['product_id'],
                'quantity' => (float) $r['quantity'],
                'reason' => $r['reason'] ?? null,
            ])->all(),
        ];
    }

    public function prStore(Request $request)
    {
        $this->need('create-pembelian');
        $data = $this->prData($request);

        DB::transaction(function () use ($data) {
            $pr = PurchaseRequisition::create($data['header'] + [
                'pr_number' => PurchaseRequisition::generateNumber(),
                'requested_by' => auth()->id(),
                'status' => 'draft',
            ]);
            foreach ($data['items'] as $row) {
                $stock = Product::whereKey($row['product_id'])->value('current_stock') ?? 0;
                $pr->items()->create($row + ['current_stock_snapshot' => $stock]);
            }
        });

        return redirect('/app/purchase-requisitions')->with('success', 'Permintaan pembelian dibuat (draft).');
    }

    public function prSubmit(PurchaseRequisition $requisition)
    {
        $this->need('edit-pembelian');
        abort_if($requisition->status !== 'draft', 422, 'Hanya PR draft yang bisa diajukan.');

        $requisition->update(['status' => 'submitted', 'submitted_at' => now()]);

        return redirect('/app/purchase-requisitions')->with('success', "PR {$requisition->pr_number} diajukan.");
    }

    public function prDestroy(PurchaseRequisition $requisition)
    {
        $this->need('delete-pembelian');
        abort_if($requisition->status !== 'draft', 422, 'Hanya PR draft yang bisa dihapus.');

        DB::transaction(function () use ($requisition) {
            $requisition->items()->delete();
            $requisition->delete();
        });

        return redirect('/app/purchase-requisitions')->with('success', 'PR draft dihapus.');
    }

    // ── Kontrak supplier ──────────────────────────────────────────

    public function contractCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-contract-form', [
            'contract' => new SupplierContract(['status' => 'active', 'payment_terms' => 'Net 30']),
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function contractData(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'value' => 'required|numeric|min:0',
            'terms' => 'nullable|string|max:2000',
            'payment_terms' => 'required|in:Net 30,COD,Net 15,Net 60',
            'status' => 'required|in:active,expired,terminated',
        ]);

        return $data;
    }

    public function contractStore(Request $request)
    {
        $this->need('create-pembelian');
        $data = $this->contractData($request);

        $ct = SupplierContract::create($data + [
            'contract_number' => 'CTR-' . now()->format('Ymd') . '-' . str_pad((string) (SupplierContract::whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT),
        ]);

        return redirect('/app/supplier-contracts')->with('success', "Kontrak {$ct->contract_number} dibuat.");
    }

    public function contractEdit(SupplierContract $contract)
    {
        $this->need('edit-pembelian');

        return view('app.pages.supply-contract-form', [
            'contract' => $contract,
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function contractUpdate(Request $request, SupplierContract $contract)
    {
        $this->need('edit-pembelian');

        $contract->update($this->contractData($request));

        return redirect('/app/supplier-contracts')->with('success', 'Kontrak disimpan.');
    }

    public function contractDestroy(SupplierContract $contract)
    {
        $this->need('delete-pembelian');
        $contract->delete();

        return redirect('/app/supplier-contracts')->with('success', 'Kontrak dihapus.');
    }

    // ── Rating supplier ───────────────────────────────────────────

    public function ratingCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-rating-form', [
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => PurchaseOrder::orderByDesc('id')->limit(200)->get(['id', 'po_number']),
        ]);
    }

    public function ratingStore(Request $request)
    {
        $this->need('create-pembelian');

        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'on_time' => 'required|integer|min:1|max:5',
            'quality' => 'required|integer|min:1|max:5',
            'price_competitiveness' => 'required|integer|min:1|max:5',
            'communication' => 'required|integer|min:1|max:5',
            'notes' => 'nullable|string|max:1000',
        ]);

        SupplierRating::create($data);

        return redirect('/app/supplier-ratings')->with('success', 'Penilaian supplier disimpan.');
    }

    public function ratingDestroy(SupplierRating $rating)
    {
        $this->need('delete-pembelian');
        $rating->delete();

        return redirect('/app/supplier-ratings')->with('success', 'Penilaian dihapus.');
    }

    // ── Konsinyasi ────────────────────────────────────────────────

    public function consignmentCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-consignment-form', [
            'consignment' => new Consignment(['status' => 'active', 'start_date' => now()]),
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    private function consignmentData(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'required|exists:outlets,id',
            'quantity' => 'required|integer|min:1|max:999999',
            'unit_price' => 'required|numeric|min:0',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'start_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        return $data;
    }

    public function consignmentStore(Request $request)
    {
        $this->need('create-pembelian');
        $data = $this->consignmentData($request);

        $c = Consignment::create($data + [
            'consignment_number' => 'KS-' . now()->format('Ymd') . '-' . str_pad((string) (Consignment::whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT),
            'sold_quantity' => 0,
            'status' => 'active',
        ]);

        return redirect('/app/consignments')->with('success', "Konsinyasi {$c->consignment_number} dibuat.");
    }

    public function consignmentEdit(Consignment $consignment)
    {
        $this->need('edit-pembelian');
        abort_if($consignment->status !== 'active', 422, 'Hanya konsinyasi aktif yang bisa diubah.');

        return view('app.pages.supply-consignment-form', [
            'consignment' => $consignment,
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function consignmentUpdate(Request $request, Consignment $consignment)
    {
        $this->need('edit-pembelian');
        abort_if($consignment->status !== 'active', 422, 'Hanya konsinyasi aktif yang bisa diubah.');

        $consignment->update($this->consignmentData($request));

        return redirect('/app/consignments')->with('success', 'Konsinyasi disimpan.');
    }

    public function consignmentDestroy(Consignment $consignment)
    {
        $this->need('delete-pembelian');
        abort_if($consignment->sold_quantity > 0, 422, 'Konsinyasi yang sudah ada penjualan tidak bisa dihapus.');
        $consignment->delete();

        return redirect('/app/consignments')->with('success', 'Konsinyasi dihapus.');
    }

    // ── Bahan baku ────────────────────────────────────────────────

    public function materialCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-material-form', [
            'material' => new RawMaterial(['active' => true]),
            'outlets' => $this->outlets(),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function materialData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:raw_materials,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'outlet_id' => 'required|exists:outlets,id',
            'unit_id' => 'required|exists:units,id',
            'cost_per_unit' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'active' => 'nullable|boolean',
        ]);
        $data['min_stock'] = $data['min_stock'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        return $data;
    }

    public function materialStore(Request $request)
    {
        $this->need('create-inventori');

        RawMaterial::create($this->materialData($request));

        return redirect('/app/raw-materials')->with('success', 'Bahan baku dibuat.');
    }

    public function materialEdit(RawMaterial $material)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-material-form', [
            'material' => $material,
            'outlets' => $this->outlets(),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function materialUpdate(Request $request, RawMaterial $material)
    {
        $this->need('edit-inventori');

        $material->update($this->materialData($request, $material->id));

        return redirect('/app/raw-materials')->with('success', 'Bahan baku disimpan.');
    }

    public function materialDestroy(RawMaterial $material)
    {
        $this->need('delete-inventori');
        if ($material->recipeItems()->exists()) {
            return back()->withErrors(['material' => 'Bahan dipakai di resep — tidak bisa dihapus.']);
        }
        $material->delete();

        return redirect('/app/raw-materials')->with('success', 'Bahan baku dihapus.');
    }

    // ── Perakitan ─────────────────────────────────────────────────

    public function assemblyCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-assembly-form', [
            'assembly' => new AssemblyOrder(['status' => 'draft']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
            'materials' => RawMaterial::where('active', true)->orderBy('name')->get(['id', 'name', 'unit_id']),
        ]);
    }

    public function assemblyStore(Request $request)
    {
        $this->need('create-inventori');

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'required|exists:outlets,id',
            'quantity' => 'required|integer|min:1|max:999999',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.raw_material_id' => 'required|exists:raw_materials,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        DB::transaction(function () use ($data) {
            $asm = AssemblyOrder::create([
                'assembly_number' => AssemblyOrder::generateAssemblyNumber(),
                'product_id' => $data['product_id'],
                'outlet_id' => $data['outlet_id'],
                'user_id' => auth()->id(),
                'quantity' => $data['quantity'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $row) {
                $asm->items()->create([
                    'raw_material_id' => $row['raw_material_id'],
                    'quantity' => $row['quantity'],
                ]);
            }
        });

        return redirect('/app/assembly-orders')->with('success', 'Assembly order dibuat (draft).');
    }

    public function assemblyDestroy(AssemblyOrder $assembly)
    {
        $this->need('delete-inventori');
        abort_if($assembly->status !== 'draft', 422, 'Hanya assembly draft yang bisa dihapus.');

        DB::transaction(function () use ($assembly) {
            $assembly->items()->delete();
            $assembly->delete();
        });

        return redirect('/app/assembly-orders')->with('success', 'Assembly draft dihapus.');
    }

    // ── Purchase order: ubah draft + alur status ──────────────────

    public function poEdit(PurchaseOrder $order)
    {
        $this->need('edit-pembelian');
        abort_if($order->status !== 'draft', 422, 'Hanya PO draft yang bisa diubah.');

        return view('app.pages.supply-po-form', [
            'order' => $order,
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function poUpdate(Request $request, PurchaseOrder $order)
    {
        $this->need('edit-pembelian');
        abort_if($order->status !== 'draft', 422, 'Hanya PO draft yang bisa diubah.');

        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'outlet_id' => 'required|exists:outlets,id',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);
        $order->update($data);

        return redirect('/app/purchase-orders')->with('success', 'PO disimpan.');
    }

    public function poDestroy(PurchaseOrder $order)
    {
        $this->need('delete-pembelian');
        abort_if($order->status !== 'draft', 422, 'Hanya PO draft yang bisa dihapus.');

        DB::transaction(function () use ($order) {
            $order->purchaseOrderItems()->delete();
            $order->delete();
        });

        return redirect('/app/purchase-orders')->with('success', 'PO draft dihapus.');
    }

    private function poStatus(PurchaseOrder $order, string $from, string $to, string $perm): \Illuminate\Http\RedirectResponse
    {
        $this->need($perm);
        abort_if($order->status !== $from, 422, "Status PO harus {$from} untuk aksi ini.");

        $order->update(['status' => $to]);

        return redirect('/app/purchase-orders')->with('success', "PO {$order->po_number}: {$from} → {$to}.");
    }

    public function poOrder(PurchaseOrder $order)
    {
        return $this->poStatus($order, 'draft', 'ordered', 'edit-pembelian');
    }

    public function poReceive(PurchaseOrder $order)
    {
        // Model event otomatis memposting jurnal persediaan/hutang.
        return $this->poStatus($order, 'ordered', 'received', 'edit-pembelian');
    }

    public function poCancel(PurchaseOrder $order)
    {
        $this->need('edit-pembelian');
        abort_if(! in_array($order->status, ['draft', 'ordered'], true), 422, 'PO yang sudah diterima/dibatalkan tidak bisa dibatalkan.');

        $order->update(['status' => 'cancelled']);

        return redirect('/app/purchase-orders')->with('success', "PO {$order->po_number} dibatalkan.");
    }

    // ── Transfer stok antar outlet ────────────────────────────────

    public function transferCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-transfer-form', [
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'current_stock']),
        ]);
    }

    public function transferStore(Request $request)
    {
        $this->need('create-inventori');

        $data = $request->validate([
            'from_outlet_id' => 'required|exists:outlets,id|different:to_outlet_id',
            'to_outlet_id' => 'required|exists:outlets,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
        ]);
        $this->authorizeOutlet($data['from_outlet_id'] ?? null);
        $this->authorizeOutlet($data['to_outlet_id'] ?? null);

        $transfer = DB::transaction(function () use ($data) {
            $prefix = 'STF-' . now()->format('Ymd') . '-';
            $last = StockTransfer::where('transfer_number', 'like', $prefix . '%')->orderByDesc('transfer_number')->first();
            $num = $last ? ((int) substr($last->transfer_number, -4) + 1) : 1;

            $transfer = StockTransfer::create([
                'transfer_number' => $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT),
                'from_outlet_id' => $data['from_outlet_id'],
                'to_outlet_id' => $data['to_outlet_id'],
                'user_id' => auth()->id(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                $transfer->stockTransferItems()->create([
                    'product_id' => $i['product_id'],
                    'quantity' => $i['quantity'],
                ]);
            }

            return $transfer;
        });

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} dibuat (draft).");
    }

    public function transferSend(StockTransfer $transfer)
    {
        $this->need('edit-inventori');
        abort_if($transfer->status !== 'draft', 422, 'Hanya transfer draft yang bisa dikirim.');

        $transfer->update(['status' => 'sent']);

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} dikirim.");
    }

    public function transferReceive(StockTransfer $transfer)
    {
        // Paritas API: catat mutasi keluar/masuk per outlet + status received.
        $this->need('edit-inventori');
        abort_if($transfer->status === 'received', 422, 'Transfer sudah diterima sebelumnya.');
        abort_if($transfer->status !== 'sent', 422, 'Hanya transfer yang sudah dikirim yang bisa diterima.');

        DB::transaction(function () use ($transfer) {
            foreach ($transfer->stockTransferItems as $item) {
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'outlet_id' => $transfer->from_outlet_id,
                    'type' => 'out',
                    'quantity' => $item->quantity,
                    'reference_type' => 'transfer',
                    'reference_id' => $transfer->id,
                    'notes' => 'Transfer keluar #' . $transfer->transfer_number,
                ]);
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'outlet_id' => $transfer->to_outlet_id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'reference_type' => 'transfer',
                    'reference_id' => $transfer->id,
                    'notes' => 'Transfer masuk #' . $transfer->transfer_number,
                ]);
            }
            $transfer->update(['status' => 'received']);
        });

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} diterima.");
    }

    public function transferCancel(StockTransfer $transfer)
    {
        $this->need('edit-inventori');
        abort_if(in_array($transfer->status, ['received', 'cancelled'], true), 422, 'Transfer yang sudah diterima/dibatalkan tidak bisa dibatalkan.');

        $transfer->update(['status' => 'cancelled']);

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} dibatalkan.");
    }

    public function transferDestroy(StockTransfer $transfer)
    {
        $this->need('delete-inventori');
        abort_if($transfer->status !== 'draft', 422, 'Hanya transfer draft yang bisa dihapus.');

        DB::transaction(function () use ($transfer) {
            $transfer->stockTransferItems()->delete();
            $transfer->delete();
        });

        return redirect('/app/stock-transfers')->with('success', 'Transfer draft dihapus.');
    }

    public const WRITEOFF_REASONS = ['expired', 'damaged', 'loss', 'other'];

    // ── Write-off: barang rusak/hilang/kadaluarsa ─────────────────
    // Write-off: kurangi stok + mutasi + jurnal beban otomatis.

    public function writeoffCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-writeoff-form', [
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'current_stock', 'cost_price']),
        ]);
    }

    public function writeoffStore(Request $request)
    {
        $this->need('create-inventori');

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'outlet_id' => 'required|exists:outlets,id',
            'quantity' => 'required|integer|min:1|max:100000',
            'unit_cost' => 'required|numeric|min:0',
            'reason' => 'required|in:' . implode(',', self::WRITEOFF_REASONS),
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        DB::transaction(function () use ($data) {
            $prefix = 'WO-' . now()->format('Ymd') . '-';
            $last = WriteOff::where('writeoff_number', 'like', $prefix . '%')->orderByDesc('writeoff_number')->value('writeoff_number');
            $seq = $last ? ((int) substr($last, -4) + 1) : 1;

            $record = WriteOff::create($data + [
                'writeoff_number' => $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'user_id' => auth()->id(),
                'total_loss' => (float) $data['unit_cost'] * (int) $data['quantity'],
            ]);

            if ($record->product_variant_id) {
                ProductVariant::whereKey($record->product_variant_id)->decrement('current_stock', $record->quantity);
            } else {
                Product::whereKey($record->product_id)->decrement('current_stock', $record->quantity);
            }

            StockMovement::create([
                'product_id' => $record->product_id,
                'product_variant_id' => $record->product_variant_id,
                'outlet_id' => $record->outlet_id,
                'type' => 'adjustment',
                'quantity' => -$record->quantity,
                'reference_type' => 'writeoff',
                'reference_id' => $record->id,
                'notes' => 'Write-off: ' . $record->writeoff_number,
            ]);

            $expenseAccount = Account::firstOrCreate(
                ['code' => '5-9000'],
                ['name' => 'Beban Write-Off', 'type' => 'expense', 'normal_balance' => 'debit', 'active' => true]
            );
            $inventoryAccount = Account::firstOrCreate(
                ['code' => '1-1300'],
                ['name' => 'Persediaan', 'type' => 'asset', 'normal_balance' => 'debit', 'active' => true]
            );

            $journal = JournalEntry::create([
                'journal_number' => JournalEntry::generateNextNumber(true),
                'journal_date' => today(),
                'reference_type' => 'writeoff',
                'reference_id' => $record->id,
                'description' => 'Write-Off: ' . $record->writeoff_number,
                'status' => 'posted',
                'posted_at' => now(),
            ]);
            $journal->items()->create([
                'account_id' => $expenseAccount->id, 'debit' => $record->total_loss,
                'credit' => 0, 'description' => 'Beban write-off barang',
            ]);
            $journal->items()->create([
                'account_id' => $inventoryAccount->id, 'debit' => 0,
                'credit' => $record->total_loss, 'description' => 'Pengurangan persediaan',
            ]);
        });

        return redirect('/app/stock-adjustments')->with('success', 'Write-off dicatat (stok, mutasi, dan jurnal terposting).');
    }

    public const BIN_ZONES = ['Depan', 'Belakang', 'Atas', 'Gudang'];

    // ── Lokasi bin ────────────────────────────────────────────────

    public function binCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-bin-form', [
            'bin' => new BinLocation(['active' => true]),
            'outlets' => $this->outlets(),
        ]);
    }

    private function binData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'code' => 'required|string|max:50|unique:bin_locations,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'name' => 'required|string|max:200',
            'zone' => 'required|in:' . implode(',', self::BIN_ZONES),
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->boolean('active', true);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        return $data;
    }

    public function binStore(Request $request)
    {
        $this->need('create-inventori');

        BinLocation::create($this->binData($request));

        return redirect('/app/bin-locations')->with('success', 'Lokasi bin dibuat.');
    }

    public function binEdit(BinLocation $bin)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-bin-form', [
            'bin' => $bin,
            'outlets' => $this->outlets(),
        ]);
    }

    public function binUpdate(Request $request, BinLocation $bin)
    {
        $this->need('edit-inventori');

        $bin->update($this->binData($request, $bin->id));

        return redirect('/app/bin-locations')->with('success', 'Lokasi bin disimpan.');
    }

    public function binDestroy(BinLocation $bin)
    {
        $this->need('delete-inventori');
        if ($bin->products()->exists()) {
            return back()->withErrors(['bin' => "Bin dipakai {$bin->products()->count()} produk — pindahkan dulu."]);
        }
        $bin->delete();

        return redirect('/app/bin-locations')->with('success', 'Lokasi bin dihapus.');
    }

    public const SERIAL_STATUSES = ['in_stock', 'sold', 'returned', 'defective'];

    // ── Nomor seri / IMEI ─────────────────────────────────────────

    public function serialCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-serial-form', [
            'serial' => new SerialNumber(['status' => 'in_stock']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    private function serialData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'nullable|exists:outlets,id',
            'serial_number' => 'required|string|max:100|unique:serial_numbers,serial_number' . ($ignoreId ? ',' . $ignoreId : ''),
            'status' => 'required|in:' . implode(',', self::SERIAL_STATUSES),
            'warranty_expires_at' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null, false);

        return $data;
    }

    public function serialStore(Request $request)
    {
        $this->need('create-inventori');

        SerialNumber::create($this->serialData($request));

        return redirect('/app/serial-numbers')->with('success', 'Nomor seri didaftarkan.');
    }

    public function serialEdit(SerialNumber $serial)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-serial-form', [
            'serial' => $serial,
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function serialUpdate(Request $request, SerialNumber $serial)
    {
        $this->need('edit-inventori');

        $serial->update($this->serialData($request, $serial->id));

        return redirect('/app/serial-numbers')->with('success', 'Nomor seri disimpan.');
    }

    public function serialDestroy(SerialNumber $serial)
    {
        $this->need('delete-inventori');
        $serial->delete();

        return redirect('/app/serial-numbers')->with('success', 'Nomor seri dihapus.');
    }

    // ── Konversi satuan ───────────────────────────────────────────

    public function conversionCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-conversion-form', [
            'conversion' => new UnitConversion(['conversion_rate' => 1]),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'code']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    private function conversionData(Request $request): array
    {
        $data = $request->validate([
            'from_unit_id' => 'required|exists:units,id|different:to_unit_id',
            'to_unit_id' => 'required|exists:units,id',
            'conversion_rate' => 'required|numeric|min:0.0001',
            'product_id' => 'nullable|exists:products,id',
        ]);

        return $data;
    }

    public function conversionStore(Request $request)
    {
        $this->need('create-inventori');

        UnitConversion::create($this->conversionData($request));

        return redirect('/app/unit-conversions')->with('success', 'Konversi satuan dibuat.');
    }

    public function conversionEdit(UnitConversion $conversion)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-conversion-form', [
            'conversion' => $conversion,
            'units' => Unit::orderBy('name')->get(['id', 'name', 'code']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function conversionUpdate(Request $request, UnitConversion $conversion)
    {
        $this->need('edit-inventori');

        $conversion->update($this->conversionData($request));

        return redirect('/app/unit-conversions')->with('success', 'Konversi disimpan.');
    }

    public function conversionDestroy(UnitConversion $conversion)
    {
        $this->need('delete-inventori');
        $conversion->delete();

        return redirect('/app/unit-conversions')->with('success', 'Konversi dihapus.');
    }
}
