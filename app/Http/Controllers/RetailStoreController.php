<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Aksi simpan sederhana untuk form POS Retail (100% Tillora).
 */
class RetailStoreController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses untuk aksi ini.');
    }

    public function storeProduct(Request $request)
    {
        $this->need('create-inventori');
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'current_stock' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        $v['cost_price'] = $v['cost_price'] ?? 0;
        $v['current_stock'] = $v['current_stock'] ?? 0;
        $v['min_stock'] = $v['min_stock'] ?? 0;

        if ($request->hasFile('image')) {
            $v['image'] = $request->file('image')->store(\App\Support\Saas\TenantFiles::dir('products'), 'public');
        } else {
            unset($v['image']);
        }

        $product = Product::create($v);

        return redirect('/app/product-details?id='.$product->id)->with('success', 'Produk "'.$product->name.'" berhasil ditambahkan.');
    }

    public function storeOutletPrice(Request $request)
    {
        $this->need('edit-inventori');
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'required|exists:outlets,id',
            'selling_price' => 'required|numeric|min:0',
            'member_price' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
        ]);
        $this->authorizeOutlet($data['outlet_id']);

        \App\Models\ProductOutletPrice::updateOrCreate(
            ['product_id' => $data['product_id'], 'outlet_id' => $data['outlet_id']],
            [
                'selling_price' => $data['selling_price'],
                'member_price' => $data['member_price'] ?? null,
                'wholesale_price' => $data['wholesale_price'] ?? null,
            ]
        );

        return back()->with('success', 'Harga per outlet disimpan.');
    }

    public function destroyOutletPrice(\App\Models\ProductOutletPrice $outletPrice)
    {
        $this->need('edit-inventori');
        $this->authorizeOutlet($outletPrice->outlet_id);
        $outletPrice->delete();

        return back()->with('success', 'Override harga outlet dihapus.');
    }

    public function storeCustomer(Request $request)
    {
        $this->need('create-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:customers,email'],
            'address' => ['nullable', 'string'],
            'customer_group_id' => ['nullable', 'exists:customer_groups,id'],
        ]);

        $customer = Customer::create($v);

        return redirect('/app/customer-details?id='.$customer->id)->with('success', 'Pelanggan "'.$customer->name.'" berhasil didaftarkan.');
    }

    public function customerUpdate(Request $request, Customer $customer)
    {
        $this->need('edit-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255|unique:customers,email,'.$customer->id,
            'address' => 'nullable|string',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'active' => 'nullable|boolean',
        ]);
        $v['active'] = $request->boolean('active', true);

        $customer->update($v);

        return redirect('/app/customer-details?id='.$customer->id)->with('success', 'Pelanggan "'.$customer->name.'" berhasil diperbarui.');
    }

    public function customerDestroy(Customer $customer)
    {
        $this->need('delete-master-data');

        if ($customer->orders()->exists()) {
            return back()->withErrors(['customer' => 'Pelanggan sudah punya transaksi; nonaktifkan saja.']);
        }
        $name = $customer->name;
        $customer->delete();

        return redirect('/app/customers-list')->with('success', 'Pelanggan "'.$name.'" dihapus.');
    }

    public function supplierStore(Request $request)
    {
        $this->need('create-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'active' => 'nullable|boolean',
        ]);
        $v['active'] = $request->boolean('active', true);

        $supplier = Supplier::create($v);

        return redirect('/app/supplier-details?id='.$supplier->id)->with('success', 'Supplier "'.$supplier->name.'" berhasil ditambahkan.');
    }

    public function supplierUpdate(Request $request, Supplier $supplier)
    {
        $this->need('edit-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'active' => 'nullable|boolean',
        ]);
        $v['active'] = $request->boolean('active', true);

        $supplier->update($v);

        return redirect('/app/supplier-details?id='.$supplier->id)->with('success', 'Supplier "'.$supplier->name.'" berhasil diperbarui.');
    }

    public function supplierDestroy(Supplier $supplier)
    {
        $this->need('delete-master-data');

        if ($supplier->purchaseOrders()->exists() || $supplier->payables()->exists()) {
            return back()->withErrors(['supplier' => 'Supplier sudah punya order/hutang; nonaktifkan saja.']);
        }
        $name = $supplier->name;
        $supplier->delete();

        return redirect('/app/suppliers-list')->with('success', 'Supplier "'.$name.'" dihapus.');
    }

    public function updateProduct(Request $request, Product $product)
    {
        $this->need('edit-inventori');

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|max:100|unique:products,barcode,' . $product->id,
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit_id' => 'nullable|exists:units,id',
            'selling_price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'member_price' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'max_stock' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
        ]);

        $payload = [
            'name' => $v['name'],
            'sku' => $v['sku'],
            'barcode' => $v['barcode'] ?? null,
            'category_id' => $v['category_id'] ?? null,
            'brand_id' => $v['brand_id'] ?? null,
            'unit_id' => $v['unit_id'] ?? null,
            'selling_price' => $v['selling_price'],
            'cost_price' => $v['cost_price'] ?? 0,
            'wholesale_price' => $v['wholesale_price'] ?? null,
            'member_price' => $v['member_price'] ?? null,
            'min_stock' => $v['min_stock'] ?? 0,
            'max_stock' => $v['max_stock'] ?? 0,
            'active' => $request->boolean('active', true),
        ];

        if ($request->hasFile('image')) {
            \App\Support\Saas\TenantFiles::deleteOwned($product->image);
            $payload['image'] = $request->file('image')->store(\App\Support\Saas\TenantFiles::dir('products'), 'public');
        }

        $product->update($payload);

        return redirect('/app/product-details?id=' . $product->id)->with('success', 'Produk "' . $product->name . '" berhasil diperbarui.');
    }

    public function storePurchaseOrder(Request $request)
    {
        $this->need('create-pembelian');
        $v = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $total = collect($v['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_price']);

        $po = PurchaseOrder::create([
            'po_number' => PurchaseOrder::generateNumber(),
            'supplier_id' => $v['supplier_id'],
            'outlet_id' => $this->defaultOutletId(),
            'user_id' => auth()->id(),
            'total_amount' => $total,
            'status' => 'draft',
            'notes' => $v['notes'] ?? null,
        ]);

        foreach ($v['items'] as $i) {
            $po->purchaseOrderItems()->create([
                'product_id' => $i['product_id'],
                'quantity' => $i['quantity'],
                'unit_price' => $i['unit_price'],
                'subtotal' => $i['quantity'] * $i['unit_price'],
            ]);
        }

        return redirect('/app/purchase-order-details?id='.$po->id)->with('success', 'PO '.$po->po_number.' berhasil dibuat.');
    }

    public function storeHeldCart(Request $request)
    {
        $this->need('pos-access');
        $v = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ]);

        $cart = \App\Models\HeldCart::create([
            'outlet_id' => $this->defaultOutletId(),
            'user_id' => auth()->id(),
            'customer_id' => $v['customer_id'] ?? null,
            'label' => ($v['label'] ?? '') !== '' ? $v['label'] : 'Kasir '.now()->format('d M H:i'),
            'items' => collect($v['items'])->map(fn ($i) => [
                'product_id' => $i['product_id'],
                'qty' => $i['qty'],
                'price' => $i['price'],
            ])->values()->all(),
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'id' => $cart->id]);
        }

        return redirect('/app/pos-hold-orders')->with('success', 'Keranjang ditahan sebagai "'.$cart->label.'".');
    }

    public function storeBroadcast(Request $request)
    {
        $this->need('create-marketing');
        $v = $request->validate([
            'customer_group_id' => ['nullable', 'exists:customer_groups,id'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $query = \App\Models\Customer::where('active', true)->whereNotNull('phone');
        if (! empty($v['customer_group_id'])) {
            $query->where('customer_group_id', $v['customer_group_id']);
        }
        $customers = $query->get();
        if ($customers->isEmpty()) {
            return back()->with('error', 'Tidak ada customer dengan nomor WA pada filter ini.');
        }

        $wa = new \App\Services\WhatsAppService;
        $sent = 0;
        foreach ($customers as $customer) {
            try {
                if ($wa->sendCustom($customer->phone, $v['message'])) {
                    $sent++;
                }
            } catch (\Throwable $e) {
            }
        }

        return back()->with('success', "Broadcast terkirim ke {$sent} dari {$customers->count()} customer.");
    }

    public function storeStockTake(Request $request)
    {
        $this->need('create-inventori');
        $v = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.system_qty' => ['required', 'integer', 'min:0'],
            'items.*.actual_qty' => ['required', 'integer', 'min:0'],
        ]);
        $this->authorizeOutlet($v['outlet_id'] ?? null);

        $count = 0;
        \Illuminate\Support\Facades\DB::transaction(function () use ($v, &$count) {
            $prefix = 'SO-'.\Carbon\Carbon::now()->format('Ymd').'-';
            $last = \App\Models\StockOpname::where('opname_number', 'like', $prefix.'%')
                ->orderByRaw('LENGTH(opname_number) DESC, opname_number DESC')->first();
            $num = $last ? (int) substr($last->opname_number, strlen($prefix)) + 1 : 1;

            $opname = \App\Models\StockOpname::create([
                'opname_number' => $prefix.str_pad($num, 4, '0', STR_PAD_LEFT),
                'outlet_id' => $v['outlet_id'],
                'user_id' => auth()->id(),
                'status' => 'completed',
                'notes' => 'Stock take via halaman Tillora pada '.\Carbon\Carbon::now()->format('d/m/Y H:i'),
            ]);

            foreach ($v['items'] as $i) {
                $diff = (int) $i['actual_qty'] - (int) $i['system_qty'];
                $opname->stockOpnameItems()->create([
                    'product_id' => $i['product_id'],
                    'system_stock' => (int) $i['system_qty'],
                    'actual_stock' => (int) $i['actual_qty'],
                    'difference' => $diff,
                    'notes' => 'Stock take Tillora',
                ]);
                if ($diff !== 0) {
                    \App\Models\Product::where('id', $i['product_id'])->update(['current_stock' => (int) $i['actual_qty']]);
                }
                $count++;
            }
        });

        return redirect('/app/inventory-history')->with('success', "Stock take selesai — {$count} produk dicatat.");
    }

    public function profileUpdate(Request $request)
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.auth()->id()],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user = auth()->user();
        $user->name = $v['name'];
        $user->email = $v['email'];
        if (! empty($v['password'])) {
            $user->password = $v['password'];
        }
        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function settingsUpdate(Request $request)
    {
        $this->need('edit-sistem');
        $v = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'serial_tracking_default' => ['required', 'in:none,optional,required'],
        ]);

        SystemSetting::setValue('app_name', $v['app_name']);
        SystemSetting::setValue('serial_tracking_default', $v['serial_tracking_default']);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
