<?php

namespace App\Services\Saas\Payment;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Adapter callback Tripay untuk billing langganan SAAS CORE.
 * Signature: HMAC-SHA256(raw body, TRIPAY_PRIVATE_KEY) di header X-Callback-Signature.
 */
class TripayPaymentAdapter implements PaymentProviderAdapter
{
    public function __construct(private TripayClient $client) {}

    public function name(): string
    {
        return 'tripay';
    }

    public function verifyWebhook(Request $request): array
    {
        if (! $this->client->isConfigured()) {
            throw new HttpException(401, 'Provider nonaktif.');
        }

        $raw = (string) $request->getContent();
        $signature = (string) $request->header('X-Callback-Signature', '');
        if (! $this->client->verifyCallbackSignature($raw, $signature)) {
            throw new HttpException(401, 'Unauthorized.');
        }

        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            $payload = $request->all();
        }
        if (! is_array($payload)) {
            throw new HttpException(422, 'Payload callback tidak valid.');
        }
        if (isset($payload['status'])) {
            $payload['status'] = strtoupper((string) $payload['status']);
        }

        $validator = Validator::make($payload, [
            'reference' => 'required|string|max:190',
            'merchant_ref' => 'required|string|max:190',
            'amount' => 'required|numeric|min:1',
            'status' => 'required|string|in:PAID,FAILED,EXPIRED,REFUND',
        ]);
        if ($validator->fails()) {
            throw new HttpException(422, 'Data callback Tripay tidak lengkap.');
        }
        $data = $validator->validated();

        $status = $data['status'] === 'PAID' ? 'paid' : 'failed';
        $reference = trim((string) $data['reference']);
        $merchantRef = trim((string) $data['merchant_ref']);

        return [
            'provider' => 'tripay',
            'invoice_number' => $merchantRef,
            'reference' => $reference,
            'amount' => (int) $data['amount'],
            'currency' => 'IDR',
            'status' => $status,
            'event_key' => $reference.'|'.$data['status'].'|'.$merchantRef,
        ];
    }
}
