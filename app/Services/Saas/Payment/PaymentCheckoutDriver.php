<?php

namespace App\Services\Saas\Payment;

/**
 * Driver gateway yang dapat membuat transaksi pembayaran langsung dari server
 * (mis. Tripay closed payment). Driver dipetakan lewat config saas.payment_drivers.
 */
interface PaymentCheckoutDriver
{
    /**
     * @param  array<string,mixed>  $data
     * @return array{success:bool,message?:string,reference?:?string,pay_url?:?string,checkout_url?:?string,data?:array<string,mixed>}
     */
    public function createPayment(array $data): array;
}
