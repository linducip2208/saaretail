<?php

namespace App\Services\Saas\Payment;

class PaymentGatewayManager
{
    public function adapter(string $provider): ?PaymentProviderAdapter
    {
        return match (strtolower($provider)) {
            'midtrans' => new MidtransPaymentAdapter,
            default => new ManualPaymentAdapter(strtolower($provider)),
        };
    }
}
