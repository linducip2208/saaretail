<?php

namespace App\Models\Saas;



class SubscriptionInvoice extends SaasModel
{
    protected $fillable = [
        'subscription_id', 'number', 'period_key', 'purpose', 'target_plan_id', 'target_billing_cycle',
        'amount', 'currency', 'subtotal', 'discount_amount', 'tax_amount', 'coupon_code', 'notes', 'status', 'due_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime', 'paid_at' => 'datetime',
            'subtotal' => 'integer', 'discount_amount' => 'integer', 'tax_amount' => 'integer',
        ];
    }

    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class, 'subscription_invoice_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
