<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CustomerGroup;
use App\Models\Outlet;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD Tillora untuk modul Operasional & Sistem: absensi (gate sistem),
 * provider integrasi (gate integrasi), outlet & grup pelanggan
 * (gate master-data). Karyawan = pengguna (lihat /app/team/users).
 */
class OpsController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    private function outlets()
    {
        return Outlet::where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    public const ATTENDANCE_STATUSES = ['present', 'late', 'absent', 'leave', 'sick'];

    // ── Absensi ───────────────────────────────────────────────────

    public function attendanceCreate()
    {
        $this->need('create-sistem');

        return view('app.pages.ops-attendance-form', [
            'users' => User::where('active', true)->orderBy('name')->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function attendanceStore(Request $request)
    {
        $this->need('create-sistem');

        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'outlet_id' => 'required|exists:outlets,id',
            'date' => 'required|date',
            'clock_in' => 'nullable|date_format:H:i',
            'clock_out' => 'nullable|date_format:H:i|after:clock_in',
            'status' => 'required|in:' . implode(',', self::ATTENDANCE_STATUSES),
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        Attendance::create($data);

        return redirect('/app/attendances')->with('success', 'Kehadiran dicatat.');
    }

    public function attendanceDestroy(Attendance $attendance)
    {
        $this->need('delete-sistem');
        $attendance->delete();

        return redirect('/app/attendances')->with('success', 'Catatan kehadiran dihapus.');
    }

    // ── Provider integrasi ────────────────────────────────────────

    public function providerCreate()
    {
        $this->need('create-integrasi');

        return view('app.pages.ops-provider-form', [
            'provider' => new Provider(['type' => 'payment', 'api_format' => 'rest-redirect', 'is_active' => true]),
        ]);
    }

    private function providerData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:payment,sms,email,storage',
            'api_format' => ['required', Rule::in(array_keys((array) config('saas.pos_payment_formats', [])))],
            'base_url' => 'required|url|max:500',
            'api_key' => 'nullable|string|max:1000',
            'api_secret' => 'nullable|string|max:1000',
            'webhook_secret' => 'nullable|string|max:1000',
            'merchant_id' => 'nullable|string|max:255',
            'client_id' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
        ]);

        $out = [
            'name' => $data['name'],
            'type' => $data['type'],
            'api_format' => $data['api_format'],
            'base_url' => $data['base_url'],
            'merchant_id' => $data['merchant_id'] ?? null,
            'client_id' => $data['client_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default'),
        ];
        foreach (['api_key' => 'api_key_encrypted', 'api_secret' => 'api_secret_encrypted', 'webhook_secret' => 'webhook_secret_encrypted'] as $in => $col) {
            if (! empty($data[$in])) {
                $out[$col] = encrypt($data[$in]);
            }
        }

        return $out;
    }

    public function providerStore(Request $request)
    {
        $this->need('create-integrasi');

        Provider::create($this->providerData($request));

        return redirect('/app/providers')->with('success', 'Provider dibuat (kunci tersimpan terenkripsi).');
    }

    public function providerEdit(Provider $provider)
    {
        $this->need('edit-integrasi');

        return view('app.pages.ops-provider-form', ['provider' => $provider]);
    }

    public function providerUpdate(Request $request, Provider $provider)
    {
        $this->need('edit-integrasi');

        $provider->update($this->providerData($request));

        return redirect('/app/providers')->with('success', 'Provider disimpan.');
    }

    public function providerDestroy(Provider $provider)
    {
        $this->need('delete-integrasi');
        if ($provider->paymentMethods()->exists()) {
            return back()->withErrors(['provider' => "Provider dipakai {$provider->paymentMethods()->count()} metode pembayaran — pindahkan dulu."]);
        }
        $provider->delete();

        return redirect('/app/providers')->with('success', 'Provider dihapus.');
    }

    // ── Outlet / toko ─────────────────────────────────────────────

    public function outletCreate()
    {
        $this->need('create-master-data');

        return view('app.pages.ops-outlet-form', ['outlet' => new Outlet(['active' => true])]);
    }

    private function outletData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:outlets,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->boolean('active', true);

        return $data;
    }

    public function outletStore(Request $request)
    {
        $this->need('create-master-data');

        // Batas paket SaaS (hanya saat request bertenant; instalasi tunggal bebas).
        if ($tenant = \App\Support\Saas\TenantContext::get()) {
            $ent = app(\App\Services\Saas\EntitlementService::class);
            if (! $ent->canAddOutlet($tenant, Outlet::count())) {
                return back()->withErrors(['outlet' => 'Batas outlet paket Anda tercapai. Upgrade paket untuk menambah toko.'])->withInput();
            }
        }

        Outlet::create($this->outletData($request));

        return redirect('/app/stores-list')->with('success', 'Toko dibuat.');
    }

    public function outletEdit(Outlet $outlet)
    {
        $this->need('edit-master-data');

        return view('app.pages.ops-outlet-form', ['outlet' => $outlet]);
    }

    public function outletUpdate(Request $request, Outlet $outlet)
    {
        $this->need('edit-master-data');

        $outlet->update($this->outletData($request, $outlet->id));

        return redirect('/app/stores-list')->with('success', 'Toko disimpan.');
    }

    public function outletDestroy(Outlet $outlet)
    {
        $this->need('delete-master-data');

        $used = $outlet->products()->exists() || $outlet->orders()->exists() || $outlet->purchaseOrders()->exists();
        if ($used) {
            $outlet->update(['active' => false]);

            return redirect('/app/stores-list')->with('success', 'Toko masih dipakai transaksi — dinonaktifkan (bukan dihapus).');
        }
        $outlet->delete();

        return redirect('/app/stores-list')->with('success', 'Toko dihapus.');
    }

    // ── Grup pelanggan ────────────────────────────────────────────

    public function groupCreate()
    {
        $this->need('create-master-data');

        return view('app.pages.ops-group-form', ['group' => new CustomerGroup(['discount_percent' => 0])]);
    }

    private function groupData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'min_spent' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:1000',
        ]);
    }

    public function groupStore(Request $request)
    {
        $this->need('create-master-data');

        CustomerGroup::create($this->groupData($request));

        return redirect('/app/customer-groups')->with('success', 'Grup pelanggan dibuat.');
    }

    public function groupEdit(CustomerGroup $group)
    {
        $this->need('edit-master-data');

        return view('app.pages.ops-group-form', ['group' => $group]);
    }

    public function groupUpdate(Request $request, CustomerGroup $group)
    {
        $this->need('edit-master-data');

        $group->update($this->groupData($request));

        return redirect('/app/customer-groups')->with('success', 'Grup pelanggan disimpan.');
    }

    public function groupDestroy(CustomerGroup $group)
    {
        $this->need('delete-master-data');
        if ($group->customers()->exists()) {
            return back()->withErrors(['group' => "Grup dipakai {$group->customers()->count()} pelanggan — pindahkan dulu."]);
        }
        $group->delete();

        return redirect('/app/customer-groups')->with('success', 'Grup pelanggan dihapus.');
    }

    // ── Notifikasi: tandai dibaca (cukup login, ikut halaman) ─────

    public function notificationRead(string $id)
    {
        \Illuminate\Support\Facades\DB::table('notifications')
            ->where('id', $id)->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Notifikasi ditandai dibaca.');
    }

    public function notificationReadAll()
    {
        \Illuminate\Support\Facades\DB::table('notifications')
            ->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
