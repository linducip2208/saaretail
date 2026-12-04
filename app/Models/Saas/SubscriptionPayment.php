<?php

namespace App\Models\Saas;



class SubscriptionPayment extends SaasModel
{
    protected $fillable = [
        'subscription_invoice_id', 'provider_code', 'reference', 'amount', 'status', 'payload', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function invoice()
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
