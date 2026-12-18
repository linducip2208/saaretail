<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\LicenseDevice;
use App\Models\Saas\ProductLicense;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductLicenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LicenseController extends Controller
{
    public function __construct(private ProductLicenseService $licenses) {}

    public function index()
    {
        return view('saas.licenses', [
            'licenses' => ProductLicense::with(['tenant', 'product', 'devices'])->latest()->paginate(30),
            'tenants' => Tenant::orderBy('company_name')->get(['id', 'company_name', 'slug']),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'product_slug' => 'required|string|exists:central.saas_products,slug',
            'device_limit' => 'nullable|integer|min:1|max:100',
            'expires_days' => 'nullable|integer|min:1|max:3650',
        ]);
        $license = $this->licenses->issue(
            $tenant,
            $data['product_slug'],
            (int) ($data['device_limit'] ?? 1),
            now()->addDays((int) ($data['expires_days'] ?? 365))
        );
        $this->audit($tenant->getKey(), 'license.issued', 'Lisensi '.$license->product?->slug.' dibuat.');

        return back()->with('success', 'Lisensi diterbitkan untuk '.$tenant->company_name.'.');
    }

    public function renew(ProductLicense $license)
    {
        $this->licenses->renew($license);
        $this->audit($license->tenant_id, 'license.renewed', 'Lisensi #'.$license->getKey().' diperpanjang.');

        return back()->with('success', 'Lisensi diperpanjang.');
    }

    public function suspend(ProductLicense $license)
    {
        $this->licenses->suspend($license);
        $this->audit($license->tenant_id, 'license.suspended', 'Lisensi #'.$license->getKey().' disuspend.');

        return back()->with('success', 'Lisensi disuspend.');
    }

    public function revoke(ProductLicense $license)
    {
        $this->licenses->revoke($license);
        $this->audit($license->tenant_id, 'license.revoked', 'Lisensi #'.$license->getKey().' dicabut.');

        return back()->with('success', 'Lisensi dicabut.');
    }

    public function revokeDevice(ProductLicense $license, LicenseDevice $device)
    {
        abort_unless($device->product_license_id === $license->getKey(), 404);
        $this->licenses->revokeDevice($license, $device->device_id);
        $this->audit($license->tenant_id, 'license.device_revoked', 'Perangkat '.$device->device_id.' dicabut.');

        return back()->with('success', 'Perangkat dicabut.');
    }

    private function audit(?string $tenantId, string $action, string $detail): void
    {
        SaasAuditLog::create([
            'tenant_id' => $tenantId,
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => $action,
            'detail' => $detail,
            'ip' => request()->ip(),
        ]);
    }
}
