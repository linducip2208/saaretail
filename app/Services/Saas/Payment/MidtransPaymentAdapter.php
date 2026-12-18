<?php

namespace App\Services\Saas\Payment;

use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Adapter Midtrans: signature SHA512(order_id+status_code+gross_amount+serverKey). */
class MidtransPaymentAdapter implements PaymentProviderAdapter
{
    public function name(): string
    {
        return 'midtrans';
    }

    public function verifyWebhook(Request $request): array
    {
        $serverKey = (string) config('saas.midtrans_server_key', '');
        if ($serverKey === '') {
            throw new HttpException(401, 'Provider nonaktif.');
        }
        $data = $request->validate([
            'order_id' => 'required|string',
            'status_code' => 'required|string',
            'gross_amount' => 'required|string',
            'signature_key' => 'required|string',
            'transaction_status' => 'required|string',
        ]);
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        if (! hash_equals($expected, strtolower($data['signature_key']))) {
            throw new HttpException(401, 'Unauthorized.');
        }
        $status = in_array($data['transaction_status'], ['capture', 'settlement'], true) ? 'paid' : 'failed';

        return [
            'provider' => 'midtrans',
            'invoice_number' => $data['order_id'],
            'reference' => $data['order_id'].'/'.$data['status_code'],
            'amount' => (int) $data['gross_amount'],
            'currency' => strtoupper((string) $request->input('currency', 'IDR')),
            'status' => $status,
            'event_key' => $data['order_id'].'|'.$data['status_code'].'|'.$data['transaction_status'],
        ];
    }
}
