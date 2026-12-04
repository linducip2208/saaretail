<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1',
        ]);

        $user = $request->user();
        $query = Customer::with('customerGroup')->where('active', true);

        if (! $user->hasPermission('*')) {
            $query->whereHas('orders', fn ($q) => $q->whereIn('outlet_id', $user->getAccessibleOutletIds()));
        }

        if ($request->filled('search')) {
            $search = substr($request->search, 0, 100);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')
            ->paginate(min(100, max(1, (int) ($request->per_page ?? 20))));

        return response()->json([
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function show(Customer $customer): JsonResponse
    {
        $user = request()->user();
        if (! $user->hasPermission('*') && ! $customer->orders()->whereIn('outlet_id', $user->getAccessibleOutletIds())->exists()) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke customer ini.'], 403);
        }

        $customer->load('customerGroup');

        return response()->json(['data' => $customer]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
        ]);

        $validated['active'] = true;

        $customer = Customer::create($validated);

        return response()->json(['data' => $customer], 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        // Batasan sama seperti show: non-owner hanya untuk customer
        // yang punya order di outletnya. Tanpa cek permission baru agar
        // kasir tetap bisa perbarui data member seperti sebelumnya.
        $user = $request->user();
        if (! $user->hasPermission('*') && ! $customer->orders()->whereIn('outlet_id', $user->getAccessibleOutletIds())->exists()) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke customer ini.'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'nullable|email|unique:customers,email,'.$customer->id,
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'active' => 'nullable|boolean',
        ]);

        $customer->update($validated);
        $customer->load('customerGroup');

        return response()->json(['data' => $customer]);
    }
}
