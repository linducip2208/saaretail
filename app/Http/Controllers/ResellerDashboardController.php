<?php

namespace App\Http\Controllers;

use App\Models\Saas\Reseller;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\ResellerPayout;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard reseller: kode referral, tenant yang diatribusikan,
 * komisi, payout, dan konfigurasi branding white-label.
 */
class ResellerDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::guard('saas')->user();
        $reseller = $user->isSuperadmin()
            ? Reseller::orderBy('id')->first()
            : Reseller::where('user_id', $user->getKey())->first();

        return view('reseller.dashboard', [
            'reseller' => $reseller,
            'tenants' => $reseller ? $reseller->tenants()->latest()->limit(20)->get() : collect(),
            'commissions' => $reseller ? ResellerCommission::with('tenant')->where('reseller_id', $reseller->getKey())->latest('id')->limit(50)->get() : collect(),
            'payouts' => $reseller ? ResellerPayout::where('reseller_id', $reseller->getKey())->latest('id')->limit(20)->get() : collect(),
            'referralUrl' => $reseller ? url('/daftar?ref='.$reseller->code) : null,
            'totalCommission' => $reseller ? (int) ResellerCommission::where('reseller_id', $reseller->getKey())->sum('amount') : 0,
            'paidCommission' => $reseller ? (int) ResellerCommission::where('reseller_id', $reseller->getKey())->where('status', 'paid')->sum('amount') : 0,
        ]);
    }
}
