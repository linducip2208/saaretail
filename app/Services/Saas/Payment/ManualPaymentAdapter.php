<?php

namespace App\Services\Saas\Payment;

use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Adapter webhook generik: HMAC-SHA256 raw body dengan SAAS_WEBHOOK_SECRET. */
class ManualPaymentAdapter implements PaymentProviderAdapter
{
    public function __construct(private string $provider = 'manual') {}

    public function name(): string
    {
        return $this->provider;
    }

    public function verifyWebhook(Request $request): array
    {
        $secret = (string) config('saas.webhook_secret', '');
        $sig = (string) $request->header('X-Saas-Signature', '');
        if ($secret === '' || $sig === '') {
            throw new HttpException(401, 'Unauthorized.');
        }
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $sig)) {
            throw new HttpException(401, 'Unauthorized.');
        }
        $data = $request->validate([
            'invoice_number' => 'required|string',
            'reference' => 'required|string',
            'amount' => 'required|integer|min:1',
            'currency' => 'nullable|string|size:3',
            'status' => 'required|in:paid,failed',
        ]);

        return [
            'provider' => $this->provider,
            'invoice_number' => $data['invoice_number'],
            'reference' => $data['reference'],
            'amount' => (int) $data['amount'],
            'currency' => strtoupper($data['currency'] ?? 'IDR'),
            'status' => $data['status'],
            'event_key' => $data['reference'].'|'.$data['invoice_number'].'|'.$data['status'],
        ];
    }
}
