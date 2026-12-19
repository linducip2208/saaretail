<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasPaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

/**
 * Manajemen payment gateway SaaS CORE dari admin.
 * Provider tidak di-hardcode: driver dipilih dari config('saas.payment_drivers');
 * kredensial disimpan terenkripsi dan tidak pernah ditampilkan kembali.
 */
class PaymentGatewayController extends Controller
{
    public function index()
    {
        $drivers = (array) config('saas.payment_drivers', []);
        $labels = (array) config('saas.payment_driver_labels', []);

        return view('saas.payment-gateways', [
            'gateways' => SaasPaymentGateway::orderByDesc('is_default')->orderBy('name')->get(),
            'drivers' => $drivers,
            'driverLabels' => $labels,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $gateway = SaasPaymentGateway::create([
            'code' => $data['code'],
            'driver' => $data['driver'],
            'name' => $data['name'],
            'mode' => $data['mode'] ?? 'sandbox',
            'base_url' => $data['base_url'] ?? null,
            'api_key_encrypted' => ! empty($data['api_key']) ? Crypt::encryptString($data['api_key']) : null,
            'private_key_encrypted' => ! empty($data['private_key']) ? Crypt::encryptString($data['private_key']) : null,
            'webhook_secret_encrypted' => ! empty($data['webhook_secret']) ? Crypt::encryptString($data['webhook_secret']) : null,
            'merchant_code' => $data['merchant_code'] ?? null,
            'default_channel' => ! empty($data['default_channel']) ? strtoupper($data['default_channel']) : null,
            'active' => $request->boolean('active', true),
            'is_default' => $request->boolean('is_default'),
        ]);
        if ($gateway->is_default) {
            SaasPaymentGateway::where('id', '!=', $gateway->getKey())->update(['is_default' => false]);
        }
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'payment_gateway.created',
            'detail' => 'Payment gateway '.$gateway->code.' (driver '.$gateway->driver.') dibuat.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Payment gateway '.$gateway->name.' dibuat.');
    }

    public function update(Request $request, SaasPaymentGateway $gateway)
    {
        $data = $this->validated($request, $gateway);
        $fields = [
            'code' => $data['code'],
            'driver' => $data['driver'],
            'name' => $data['name'],
            'mode' => $data['mode'] ?? 'sandbox',
            'base_url' => $data['base_url'] ?? null,
            'merchant_code' => $data['merchant_code'] ?? null,
            'default_channel' => ! empty($data['default_channel']) ? strtoupper($data['default_channel']) : null,
            'active' => $request->boolean('active'),
            'is_default' => $request->boolean('is_default'),
        ];
        if (! empty($data['api_key'])) {
            $fields['api_key_encrypted'] = Crypt::encryptString($data['api_key']);
        }
        if (! empty($data['private_key'])) {
            $fields['private_key_encrypted'] = Crypt::encryptString($data['private_key']);
        }
        if (! empty($data['webhook_secret'])) {
            $fields['webhook_secret_encrypted'] = Crypt::encryptString($data['webhook_secret']);
        }
        $gateway->update($fields);
        if ($gateway->is_default) {
            SaasPaymentGateway::where('id', '!=', $gateway->getKey())->update(['is_default' => false]);
        }
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'payment_gateway.updated',
            'detail' => 'Payment gateway '.$gateway->code.' diperbarui.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Payment gateway '.$gateway->name.' diperbarui.');
    }

    public function destroy(Request $request, SaasPaymentGateway $gateway)
    {
        $code = $gateway->code;
        $gateway->delete();
        SaasAuditLog::create([
            'saas_user_id' => Auth::guard('saas')->id(),
            'action' => 'payment_gateway.deleted',
            'detail' => 'Payment gateway '.$code.' dihapus.',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Payment gateway '.$code.' dihapus.');
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?SaasPaymentGateway $existing = null): array
    {
        $drivers = array_keys((array) config('saas.payment_drivers', []));
        $codeRule = ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9_-]{1,59}$/'];
        if ($existing) {
            $codeRule[] = Rule::unique('central.saas_payment_gateways', 'code')->ignore($existing->getKey());
        } else {
            $codeRule[] = 'unique:central.saas_payment_gateways,code';
        }
        $data = $request->validate([
            'code' => $codeRule,
            'driver' => ['required', 'string', Rule::in($drivers)],
            'name' => 'required|string|max:150',
            'mode' => 'nullable|in:sandbox,production',
            'base_url' => 'nullable|url|max:500',
            'api_key' => 'nullable|string|max:2000',
            'private_key' => 'nullable|string|max:2000',
            'webhook_secret' => 'nullable|string|max:2000',
            'merchant_code' => 'nullable|string|max:120',
            'default_channel' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]*$/'],
            'active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
        ]);
        $data['code'] = strtolower(trim($data['code']));
        $data['driver'] = strtolower(trim($data['driver']));
        $data['default_channel'] = isset($data['default_channel']) ? strtoupper(trim((string) $data['default_channel'])) : null;

        return $data;
    }
}
