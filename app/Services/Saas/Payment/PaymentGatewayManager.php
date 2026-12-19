<?php

namespace App\Services\Saas\Payment;

class PaymentGatewayManager
{
    public function adapter(string $provider): ?PaymentProviderAdapter
    {
        return match (strtolower($provider)) {
            'tripay' => new TripayPaymentAdapter(app(TripayClient::class)),
            'midtrans' => new MidtransPaymentAdapter,
            default => new ManualPaymentAdapter(strtolower($provider)),
        };
    }
}
