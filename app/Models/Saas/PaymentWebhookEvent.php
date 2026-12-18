<?php

namespace App\Models\Saas;

class PaymentWebhookEvent extends SaasModel
{
    protected $fillable = ['provider', 'event_key', 'subscription_invoice_id', 'status', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
