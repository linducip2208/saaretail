<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Reseller;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\ResellerPayout;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Services\Saas\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerController extends Controller
{
    public function __construct(private ResellerService $resellers) {}

    public function index()
    {
        return view('saas.resellers', [
            'resellers' => Reseller::withCount('tenants')->with('user')->orderBy('name')->get(),
            'commissions' => ResellerCommission::with(['reseller', 'tenant'])->latest('id')->limit(50)->get(),
            'payouts' => ResellerPayout::with('reseller')->latest('id')->limit(30)->get(),
            'resellerUsers' => SaasUser::whereHas('role', fn ($q) => $q->whereIn('slug', ['reseller', 'customer']))
                ->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['code'] = strtoupper($data['code']);
        $reseller = Reseller::create($data);
        $this->audit('reseller.created', 'Reseller '.$reseller->code.' dibuat.');

        return back()->with('success', 'Reseller '.$reseller->name.' ditambahkan (kode '.$reseller->code.').');
    }

    public function update(Request $request, Reseller $reseller)
    {
        $data = $this->validated($request, $reseller);
        $data['code'] = strtoupper($data['code']);
        $reseller->update($data);
        $this->audit('reseller.updated', 'Reseller '.$reseller->code.' diperbarui.');

        return back()->with('success', 'Reseller diperbarui.');
    }

    public function approveCommission(ResellerCommission $commission)
    {
        $this->resellers->approve($commission);
        $this->audit('reseller.commission_approved', 'Komisi #'.$commission->getKey().' disetujui.');

        return back()->with('success', 'Komisi disetujui.');
    }

    public function payCommission(ResellerCommission $commission)
    {
        $this->resellers->markPaid($commission);
        $this->audit('reseller.commission_paid', 'Komisi #'.$commission->getKey().' ditandai dibayar.');

        return back()->with('success', 'Komisi ditandai sudah dibayar.');
    }

    public function storePayout(Request $request)
    {
        $data = $request->validate([
            'reseller_id' => 'required|exists:central.resellers,id',
            'amount' => 'required|integer|min:1',
            'method' => 'nullable|string|max:40',
            'reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);
        ResellerPayout::create($data + ['paid_at' => now()]);
        $this->audit('reseller.payout', 'Payout Rp'.number_format($data['amount']).' untuk reseller #'.$data['reseller_id'].'.');

        return back()->with('success', 'Payout reseller dicatat.');
    }

    private function validated(Request $request, ?Reseller $reseller = null): array
    {
        $unique = $reseller
            ? 'unique:central.resellers,code,'.$reseller->getKey()
            : 'unique:central.resellers,code';

        return $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:40|regex:/^[A-Za-z0-9_-]+$/|'.$unique,
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:40',
            'commission_percent' => 'required|numeric|min:0|max:100',
            'user_id' => 'nullable|exists:central.saas_users,id',
            'brand_name' => 'nullable|string|max:150',
            'logo_url' => 'nullable|string|max:255',
            'primary_color' => 'nullable|string|max:20',
            'email_from_name' => 'nullable|string|max:150',
            'active' => 'nullable|boolean',
        ]) + ['active' => $request->boolean('active', true)];
    }

    private function audit(string $action, string $detail): void
    {
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
