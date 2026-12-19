<?php

namespace App\Services\Saas\Payment;

use Illuminate\Support\Facades\Http;

/**
 * Klien API Tripay (closed payment).
 *
 * Dokumentasi alur yang diimplementasikan:
 * - Base URL sandbox  : https://tripay.co.id/api-sandbox
 * - Base URL produksi : https://tripay.co.id/api
 * - Create transaksi  : POST /transaction/create, Authorization: Bearer {API_KEY}
 *   signature = HMAC-SHA256(merchant_code + merchant_ref + amount, private_key)
 * - Cek status        : GET /transaction/detail?reference=...
 * - Callback          : header X-Callback-Signature = HMAC-SHA256(raw_body, private_key)
 *
 * Kredensial tidak pernah ditulis ke log/response; jika belum diisi, klien
 * mengembalikan kegagalan aman tanpa melakukan request HTTP.
 */
class TripayClient
{
    private string $apiKey;
    private string $privateKey;
    private string $merchantCode;
    private string $mode;
    private string $baseUrlOverride;

    public function __construct(
        ?string $apiKey = null,
        ?string $privateKey = null,
        ?string $merchantCode = null,
        ?string $mode = null,
        ?string $baseUrl = null,
    ) {
        $this->apiKey = trim((string) ($apiKey ?? config('saas.tripay_api_key', '')));
        $this->privateKey = trim((string) ($privateKey ?? config('saas.tripay_private_key', '')));
        $this->merchantCode = trim((string) ($merchantCode ?? config('saas.tripay_merchant_code', '')));
        $this->mode = strtolower(trim((string) ($mode ?? config('saas.tripay_mode', 'sandbox')))) === 'production' ? 'production' : 'sandbox';
        $this->baseUrlOverride = trim((string) ($baseUrl ?? config('saas.tripay_base_url', '')));
    }

    public function mode(): string
    {
        return $this->mode;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->privateKey !== '' && $this->merchantCode !== '';
    }

    public function merchantCode(): string
    {
        return $this->merchantCode;
    }

    public function baseUrl(): string
    {
        if ($this->baseUrlOverride !== '') {
            return rtrim($this->baseUrlOverride, '/');
        }

        return $this->mode === 'production'
            ? 'https://tripay.co.id/api'
            : 'https://tripay.co.id/api-sandbox';
    }

    public function createSignature(string $merchantRef, int $amount): string
    {
        return hash_hmac('sha256', $this->merchantCode.$merchantRef.$amount, $this->privateKey);
    }

    public function verifyCallbackSignature(string $rawBody, string $signature): bool
    {
        if ($this->privateKey === '' || trim($signature) === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $this->privateKey), strtolower(trim($signature)));
    }

    /**
     * @param  array<string,mixed>  $data  method, merchant_ref, amount, customer_*, order_items, callback_url, return_url, expired_time
     * @return array{success:bool,message?:string,reference?:string,pay_url?:?string,checkout_url?:?string,data?:array<string,mixed>}
     */
    public function createClosedPayment(array $data): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Tripay belum dikonfigurasi (TRIPAY_API_KEY/TRIPAY_PRIVATE_KEY/TRIPAY_MERCHANT_CODE).'];
        }

        $method = strtoupper(trim((string) ($data['method'] ?? '')));
        $merchantRef = trim((string) ($data['merchant_ref'] ?? ''));
        $amount = (int) ($data['amount'] ?? 0);
        if ($method === '' || $merchantRef === '' || $amount < 1) {
            return ['success' => false, 'message' => 'Data transaksi Tripay tidak lengkap (method, merchant_ref, amount).'];
        }

        $payload = [
            'method' => $method,
            'merchant_ref' => $merchantRef,
            'amount' => $amount,
            'customer_name' => (string) ($data['customer_name'] ?? 'Pelanggan'),
            'customer_email' => (string) ($data['customer_email'] ?? ''),
            'customer_phone' => (string) ($data['customer_phone'] ?? ''),
            'order_items' => array_values($data['order_items'] ?? [[
                'name' => $data['description'] ?? ('Pembayaran '.$merchantRef),
                'price' => $amount,
                'quantity' => 1,
            ]]),
            'callback_url' => (string) ($data['callback_url'] ?? ''),
            'return_url' => (string) ($data['return_url'] ?? ''),
            'expired_time' => (int) ($data['expired_time'] ?? now()->addDay()->timestamp),
            'signature' => $this->createSignature($merchantRef, $amount),
        ];

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($this->baseUrl().'/transaction/create', $payload);
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke Tripay.'];
        }

        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || empty($json['success'])) {
            return [
                'success' => false,
                'message' => is_array($json) ? (string) ($json['message'] ?? 'Tripay menolak transaksi.') : 'Tripay menolak transaksi.',
            ];
        }

        $row = is_array($json['data'] ?? null) ? $json['data'] : [];

        return [
            'success' => true,
            'reference' => $row['reference'] ?? null,
            'pay_url' => $row['pay_url'] ?? null,
            'checkout_url' => $row['checkout_url'] ?? null,
            'data' => $row,
        ];
    }

    /** @return array{success:bool,message?:string,data:array<int,array<string,mixed>>} */
    public function paymentChannels(): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Tripay belum dikonfigurasi.', 'data' => []];
        }
        try {
            $response = Http::withToken($this->apiKey)->acceptJson()->timeout(20)
                ->get($this->baseUrl().'/merchant/payment-channel');
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke Tripay.', 'data' => []];
        }
        $json = $response->json();

        return [
            'success' => $response->successful() && is_array($json) && ! empty($json['success']),
            'message' => is_array($json) ? (string) ($json['message'] ?? '') : '',
            'data' => is_array($json['data'] ?? null) ? $json['data'] : [],
        ];
    }

    /** @return array{success:bool,message?:string,status?:?string,data?:array<string,mixed>} */
    public function transactionDetail(string $reference): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Tripay belum dikonfigurasi.', 'status' => null];
        }
        if (trim($reference) === '') {
            return ['success' => false, 'message' => 'Reference Tripay kosong.', 'status' => null];
        }
        try {
            $response = Http::withToken($this->apiKey)->acceptJson()->timeout(20)
                ->get($this->baseUrl().'/transaction/detail', ['reference' => $reference]);
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke Tripay.', 'status' => null];
        }
        $json = $response->json();
        $row = is_array($json['data'] ?? null) ? $json['data'] : [];

        return [
            'success' => $response->successful() && is_array($json) && ! empty($json['success']),
            'message' => is_array($json) ? (string) ($json['message'] ?? '') : '',
            'status' => $row['status'] ?? null,
            'data' => $row,
        ];
    }
}
