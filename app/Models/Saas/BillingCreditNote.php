<?php

namespace App\Models\Saas;

class BillingCreditNote extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'subscription_invoice_id', 'number', 'amount', 'reason', 'status', 'issued_by_saas_user_id',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function invoice()
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
