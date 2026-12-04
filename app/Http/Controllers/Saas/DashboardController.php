<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantDatabaseServer;
use App\Models\Saas\TenantProvisioningJob;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::guard('saas')->user();
        $mine = Tenant::when(! $user->isSuperadmin(), fn ($q) => $q->where('owner_saas_user_id', $user->getKey()));

        return view('saas.dashboard', [
            'isSuper' => $user->isSuperadmin(),
            'tenantsTotal' => (clone $mine)->count(),
            'tenantsActive' => (clone $mine)->where('status', 'active')->count(),
            'tenantsPending' => (clone $mine)->where('status', 'pending')->count(),
            'tenantsFailed' => TenantProvisioningJob::where('status', 'failed')->count(),
            'revenuePaid' => SubscriptionInvoice::where('status', 'paid')->sum('amount'),
            'invoicesPending' => SubscriptionInvoice::where('status', 'pending')->count(),
            'servers' => $user->isSuperadmin() ? TenantDatabaseServer::all() : collect(),
            'recentTenants' => (clone $mine)->latest()->limit(10)->get(),
        ]);
    }
}
