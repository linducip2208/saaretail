<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Provider;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    protected Provider $provider;

    protected array $config;

    public function __construct(Provider $provider)
    {
        $this->provider = $provider;
        $this->config = $this->buildConfig();
    }

    protected function buildConfig(): array
    {
        $config = [
            'base_url' => $this->provider->base_url,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ];

        if ($this->provider->api_key_encrypted) {
            $config['api_key'] = $this->provider->decryptApiKey();
            $config['headers']['Authorization'] = 'Basic ' . base64_encode($config['api_key'] . ':');
        }

        if ($this->provider->api_secret_encrypted) {
            $config['api_secret'] = $this->provider->decryptApiSecret();
        }

        if ($this->provider->merchant_id) {
            $config['merchant_id'] = $this->provider->merchant_id;
        }

        if ($this->provider->client_id) {
            $config['client_id'] = $this->provider->client_id;
        }

        if ($this->provider->extra_headers) {
            $config['headers'] = array_merge($config['headers'], $this->provider->extra_headers);
        }

        if ($this->provider->extra_config) {
            $config = array_merge($config, $this->provider->extra_config);
        }

        return $config;
    }

    public function createTransaction(array $orderData): array
    {
        return match ($this->provider->api_format) {
            'tripay' => $this->createTripay($orderData),
            'rest-redirect' => $this->createRestRedirect($orderData),
            'rest-api' => $this->createRestApi($orderData),
            'qr-static' => $this->createQrStatic($orderData),
            default => throw new \Exception("Unsupported API format: {$this->provider->api_format}"),
        };
    }

    /** Tripay closed payment: POST /transaction/create + signature HMAC-SHA256. */
    protected function createTripay(array $orderData): array
    {
        $apiKey = (string) ($this->config['api_key'] ?? '');
        $privateKey = (string) ($this->config['api_secret'] ?? '');
        $merchantCode = (string) ($this->config['merchant_id'] ?? '');
        if ($apiKey === '' || $privateKey === '' || $merchantCode === '') {
            return ['success' => false, 'message' => 'Kredensial Tripay belum lengkap (API Key, Private Key, Merchant Code).'];
        }

        $orderRef = trim((string) ($orderData['order_number'] ?? ''));
        $amount = (int) ($orderData['amount'] ?? 0);
        if ($orderRef === '' || $amount < 1) {
            return ['success' => false, 'message' => 'Order atau nominal Tripay tidak valid.'];
        }
        $method = strtoupper(trim((string) ($orderData['method'] ?? $orderData['payment_method_code'] ?? $this->config['tripay_method'] ?? '')));
        $methodCode = trim((string) ($orderData['payment_method_code'] ?? $method));
        if ($method === '' || $methodCode === '') {
            return ['success' => false, 'message' => 'Channel Tripay belum dipilih (method/payment method code).'];
        }
        $items = [];
        foreach ((array) ($orderData['items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $price = (int) ($item['price'] ?? $item['amount'] ?? 0);
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            if ($price > 0) {
                $items[] = [
                    'name' => (string) ($item['name'] ?? $item['product_name'] ?? 'Item'),
                    'price' => $price,
                    'quantity' => $qty,
                ];
            }
        }
        if ($items === []) {
            $items = [[
                'name' => (string) ($orderData['description'] ?? ('Pembayaran #'.$orderRef)),
                'price' => $amount,
                'quantity' => 1,
            ]];
        }
        $customer = (array) ($orderData['customer'] ?? []);
        $callbackUrl = (string) ($orderData['callback_url'] ?? rtrim((string) config('app.url'), '/').'/api/v1/webhooks/'.rawurlencode($methodCode));

        $client = new \App\Services\Saas\Payment\TripayClient(
            $apiKey,
            $privateKey,
            $merchantCode,
            'sandbox',
            (string) ($this->config['base_url'] ?? '')
        );
        $result = $client->createClosedPayment([
            'method' => $method,
            'merchant_ref' => $orderRef,
            'amount' => $amount,
            'customer_name' => trim((string) (($customer['first_name'] ?? '').' '.($customer['last_name'] ?? ''))) ?: (string) ($customer['name'] ?? 'Pelanggan'),
            'customer_email' => (string) ($customer['email'] ?? ''),
            'customer_phone' => (string) ($customer['phone'] ?? ''),
            'order_items' => $items,
            'callback_url' => $callbackUrl,
            'return_url' => (string) ($orderData['finish_url'] ?? rtrim((string) config('app.url'), '/').'/payment/finish'),
            'expired_time' => (int) ($orderData['expired_time'] ?? now()->addDay()->timestamp),
        ]);

        if (empty($result['success'])) {
            return ['success' => false, 'message' => (string) ($result['message'] ?? 'Tripay error')];
        }
        $payUrl = $result['pay_url'] ?? $result['checkout_url'] ?? null;

        return [
            'success' => true,
            'redirect_url' => $payUrl,
            'pay_url' => $payUrl,
            'checkout_url' => $result['checkout_url'] ?? null,
            'reference' => $result['reference'] ?? null,
            'token' => $result['reference'] ?? null,
        ];
    }

    protected function createRestRedirect(array $orderData): array
    {
        $payload = [
            'transaction_details' => [
                'order_id' => $orderData['order_number'],
                'gross_amount' => (int) $orderData['amount'],
            ],
            'customer_details' => $orderData['customer'] ?? [],
            'items' => $orderData['items'] ?? [],
            'callbacks' => [
                'finish' => $orderData['finish_url'] ?? config('app.url') . '/payment/finish',
                'unfinish' => $orderData['unfinish_url'] ?? config('app.url') . '/payment/unfinish',
            ],
        ];

        $response = Http::withHeaders($this->config['headers'])
            ->post($this->config['base_url'] . '/transactions', $payload);

        $this->logResponse('create_redirect', $response, $payload);

        if ($response->successful()) {
            return [
                'success' => true,
                'redirect_url' => $response->json('redirect_url'),
                'token' => $response->json('token'),
            ];
        }

        return [
            'success' => false,
            'message' => $response->json('error_messages.0') ?? 'Payment gateway error',
        ];
    }

    protected function createRestApi(array $orderData): array
    {
        $externalId = $orderData['order_number'];
        $amount = (int) $orderData['amount'];

        $payload = [
            'external_id' => $externalId,
            'amount' => $amount,
            'description' => $orderData['description'] ?? 'Payment for ' . $externalId,
            'customer' => $orderData['customer'] ?? [],
            'success_redirect_url' => $orderData['finish_url'] ?? config('app.url') . '/payment/finish',
            'failure_redirect_url' => $orderData['unfinish_url'] ?? config('app.url') . '/payment/unfinish',
        ];

        $response = Http::withHeaders($this->config['headers'])
            ->post($this->config['base_url'] . '/invoices', $payload);

        $this->logResponse('create_invoice', $response, $payload);

        if ($response->successful()) {
            return [
                'success' => true,
                'redirect_url' => $response->json('invoice_url'),
                'invoice_id' => $response->json('id'),
            ];
        }

        return [
            'success' => false,
            'message' => $response->json('message') ?? 'Payment gateway error',
        ];
    }

    protected function createQrStatic(array $orderData): array
    {
        $payload = [
            'amount' => (int) $orderData['amount'],
            'order_id' => $orderData['order_number'],
        ];

        $response = Http::withHeaders($this->config['headers'])
            ->post($this->config['base_url'] . '/qr', $payload);

        $this->logResponse('create_qr', $response, $payload);

        if ($response->successful()) {
            return [
                'success' => true,
                'qr_code' => $response->json('qr_code'),
                'qr_string' => $response->json('qr_string'),
            ];
        }

        return [
            'success' => false,
            'message' => $response->json('message') ?? 'QR generation failed',
        ];
    }

    public function checkTransactionStatus(string $transactionId): array
    {
        if ($this->provider->api_format === 'tripay') {
            $client = new \App\Services\Saas\Payment\TripayClient(
                (string) ($this->config['api_key'] ?? ''),
                (string) ($this->config['api_secret'] ?? ''),
                (string) ($this->config['merchant_id'] ?? ''),
                'sandbox',
                (string) ($this->config['base_url'] ?? '')
            );
            $detail = $client->transactionDetail($transactionId);

            return [
                'success' => (bool) ($detail['success'] ?? false),
                'status' => $detail['status'] ?? null,
                'message' => $detail['message'] ?? null,
            ];
        }

        $response = Http::withHeaders($this->config['headers'])
            ->get($this->config['base_url'] . '/transactions/' . $transactionId . '/status');

        $this->logResponse('check_status', $response);

        return [
            'success' => $response->successful(),
            'status' => $response->json('transaction_status') ?? $response->json('status'),
        ];
    }

    public function processWebhook(array $payload): array
    {
        Log::info('Payment webhook received', [
            'provider' => $this->provider->name,
            'fields' => array_keys($payload),
        ]);

        $orderNumber = $this->extractOrderNumber($payload);
        $status = $this->extractStatus($payload);

        if (! $orderNumber) {
            return ['success' => false, 'message' => 'Order number not found in payload'];
        }

        $payment = Payment::whereHas('order', fn ($q) => $q->where('order_number', $orderNumber))
            ->latest()
            ->first();

        if (! $payment) {
            Log::warning('Payment not found for webhook', ['order_number' => $orderNumber]);
            return ['success' => false, 'message' => 'Payment not found'];
        }

        $newStatus = match ($status) {
            'settlement', 'success', 'SUCCESS', 'paid', 'PAID' => 'success',
            'pending', 'PENDING', 'UNPAID' => 'pending',
            'expire', 'EXPIRED', 'failure', 'FAILED', 'deny', 'cancel' => 'failed',
            'refund', 'REFUND', 'chargeback' => 'refunded',
            default => null,
        };

        if ($newStatus) {
            // Anti-replay: status terminal tidak boleh turun/menyimpang.
            // Replay webhook lama (mis. 'failure' setelah 'success') diabaikan.
            $terminal = ['success', 'failed', 'refunded'];
            $current = $payment->status;
            if (in_array($current, $terminal, true) && $current !== $newStatus) {
                Log::warning('Payment webhook replay ignored', [
                    'order_number' => $orderNumber,
                    'current' => $current,
                    'incoming' => $newStatus,
                ]);

                return ['success' => true, 'status' => $current, 'ignored' => 'replay'];
            }

            $payment->update(['status' => $newStatus]);

            if ($newStatus === 'success') {
                $payment->order->update(['payment_status' => 'paid']);
            }

            Log::info('Payment status updated via webhook', [
                'order_number' => $orderNumber,
                'old_status' => $payment->getOriginal('status'),
                'new_status' => $newStatus,
            ]);
        }

        return ['success' => true, 'status' => $newStatus];
    }

    protected function extractOrderNumber(array $payload): ?string
    {
        return $payload['merchant_ref']
            ?? $payload['order_id']
            ?? $payload['external_id']
            ?? $payload['transaction_details']['order_id']
            ?? $payload['order']['order_number']
            ?? null;
    }

    protected function extractStatus(array $payload): ?string
    {
        return $payload['transaction_status']
            ?? $payload['status']
            ?? $payload['state']
            ?? null;
    }

    protected function logResponse(string $action, Response $response, ?array $payload = null): void
    {
        Log::debug("Payment gateway: {$action}", [
            'provider' => $this->provider->name,
            'format' => $this->provider->api_format,
            'status' => $response->status(),
            'payload_fields' => $payload ? array_keys($payload) : [],
            'response_status' => $response->status(),
        ]);
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        if ($this->provider->api_format === 'tripay') {
            $privateKey = (string) $this->provider->decryptApiSecret();
            $signature = (string) $request->header('X-Callback-Signature', '');
            if ($privateKey === '' || $signature === '') {
                return false;
            }

            return hash_equals(hash_hmac('sha256', $request->getContent(), $privateKey), strtolower(trim($signature)));
        }

        $secret = $this->provider->decryptWebhookSecret();
        if (! $secret) {
            return app()->environment('local', 'testing') && (bool) config('license.dev_bypass');
        }

        $header = (string) ($this->provider->extra_config['webhook_signature_header'] ?? 'X-Signature');
        $received = (string) $request->header($header);
        if ($received === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        return hash_equals($expected, trim(str_ireplace('sha256=', '', $received)));
    }

    public static function forPaymentMethod(int $paymentMethodId): ?self
    {
        $method = PaymentMethod::with('provider')->find($paymentMethodId);

        if (! $method?->provider || ! $method->is_gateway) {
            return null;
        }

        return new self($method->provider);
    }
}
