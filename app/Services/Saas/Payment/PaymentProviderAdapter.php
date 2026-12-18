<?php

namespace App\Services\Saas\Payment;

use Illuminate\Http\Request;

interface PaymentProviderAdapter
{
    public function name(): string;

    /**
     * Verifikasi webhook provider secara kriptografis & kembalikan data ternormalisasi:
     * invoice_number, reference, amount, currency, status(paid|failed), event_key.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function verifyWebhook(Request $request): array;
}
