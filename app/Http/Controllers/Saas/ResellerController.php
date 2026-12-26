<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Reseller;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\ResellerPayout;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasUser;
use App\Services\Saas\ResellerService;
use App\Services\Saas\WhiteLabelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerController extends Controller
{
    public function __construct(
        private ResellerService $resellers,
        private WhiteLabelService $whiteLabel,
    ) {}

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
        if (! empty($data['custom_domain'])) {
            $this->whiteLabel->issueToken($reseller);
        }
        $this->audit('reseller.created', 'Reseller '.$reseller->code.' dibuat.');

        return back()->with('success', 'Reseller '.$reseller->name.' ditambahkan (kode '.$reseller->code.').');
    }

    public function update(Request $request, Reseller $reseller)
    {
        $oldDomain = $reseller->custom_domain;
        $data = $this->validated($request, $reseller);
        $data['code'] = strtoupper($data['code']);
        $reseller->update($data);
        if (($data['custom_domain'] ?? null) !== $oldDomain) {
            if (! empty($data['custom_domain'])) {
                $this->whiteLabel->issueToken($reseller);
            } else {
                $reseller->update(['custom_domain_token' => null, 'custom_domain_verified_at' => null]);
            }
        }
        $this->audit('reseller.updated', 'Reseller '.$reseller->code.' diperbarui.');

        return back()->with('success', 'Reseller diperbarui.');
    }

    public function verifyDomain(Reseller $reseller)
    {
        if (empty($reseller->custom_domain)) {
            return back()->withErrors(['custom_domain' => 'Isi custom domain terlebih dahulu.']);
        }
        if (empty($reseller->custom_domain_token)) {
            $this->whiteLabel->issueToken($reseller);
            $reseller->refresh();
        }
        $ok = $this->whiteLabel->verifyDomain($reseller);
        $this->audit('reseller.domain_verify', 'Verifikasi domain '.$reseller->custom_domain.': '.($ok ? 'ok' : 'gagal').'.');

        return back()->with($ok ? 'success' : 'error', $ok ? 'Domain terverifikasi.' : 'TXT record verifikasi belum ditemukan.');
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

    public function autoPayout(ResellerService $resellers)
    {
        $stats = $resellers->autoPayoutApproved(Auth::guard('saas')->id());

        return back()->with('success', 'Auto payout selesai: '.$stats['payouts'].' payout, '
            .$stats['commissions'].' komisi, total Rp'.number_format($stats['total']).'.');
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

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:40|regex:/^[A-Za-z0-9_-]+$/|'.$unique,
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:40',
            'commission_percent' => 'required|numeric|min:0|max:100',
            'tenant_quota' => 'nullable|integer|min:0',
            'user_id' => 'nullable|exists:central.saas_users,id',
            'parent_reseller_id' => 'nullable|exists:central.resellers,id',
            'parent_commission_percent' => 'nullable|numeric|min:0|max:100',
            'brand_name' => 'nullable|string|max:150',
            'brand_tagline' => 'nullable|string|max:190',
            'brand_description' => 'nullable|string|max:2000',
            'logo_url' => 'nullable|string|max:500',
            'favicon_url' => 'nullable|string|max:500',
            'login_background_url' => 'nullable|string|max:500',
            'primary_color' => 'nullable|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'email_from_name' => 'nullable|string|max:150',
            'email_from_address' => 'nullable|email|max:190',
            'email_footer' => 'nullable|string|max:2000',
            'support_email' => 'nullable|email|max:190',
            'support_phone' => 'nullable|string|max:60',
            'website_url' => 'nullable|string|max:255',
            'invoice_prefix' => 'nullable|string|max:20',
            'custom_domain' => ['nullable', 'string', 'max:190', function ($attr, $value, $fail) {
                if ($value !== null && $value !== '' && ! app(WhiteLabelService::class)->isValidDomain((string) $value)) {
                    $fail('Format domain tidak valid.');
                }
            }],
            'white_label_enabled' => 'nullable|boolean',
            'hide_platform_branding' => 'nullable|boolean',
        ]);
        if (! empty($data['parent_reseller_id']) && $reseller && (int) $data['parent_reseller_id'] === (int) $reseller->getKey()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['parent_reseller_id' => 'Reseller tidak bisa menjadi parent dirinya sendiri.']);
        }
        $parentChain = ! empty($data['parent_reseller_id']) ? Reseller::find($data['parent_reseller_id']) : null;
        $guard = 0;
        while ($parentChain && $reseller && $guard++ < 20) {
            if ((int) $parentChain->getKey() === (int) $reseller->getKey() || (int) $parentChain->parent_reseller_id === (int) $reseller->getKey()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['parent_reseller_id' => 'Relasi parent reseller membentuk siklus.']);
            }
            $parentChain = $parentChain->parent_reseller_id ? Reseller::find($parentChain->parent_reseller_id) : null;
        }
        $data['tenant_quota'] = isset($data['tenant_quota']) && $data['tenant_quota'] !== '' ? (int) $data['tenant_quota'] : null;
        $data['parent_reseller_id'] = ! empty($data['parent_reseller_id']) ? (int) $data['parent_reseller_id'] : null;
        $data['parent_commission_percent'] = (float) ($data['parent_commission_percent'] ?? 0);
        $data['active'] = $request->boolean('active', $reseller?->active ?? true);
        $data['white_label_enabled'] = $request->boolean('white_label_enabled', $reseller?->white_label_enabled ?? true);
        $data['hide_platform_branding'] = $request->boolean('hide_platform_branding', $reseller?->hide_platform_branding ?? false);
        $data['custom_domain'] = isset($data['custom_domain']) && $data['custom_domain'] !== '' ? strtolower(trim($data['custom_domain'])) : null;

        return $data;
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
