<?php

namespace App\Models\Saas;



class SubscriptionInvoice extends SaasModel
{
    protected $fillable = ['subscription_id', 'number', 'amount', 'status', 'due_at', 'paid_at'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'paid_at' => 'datetime'];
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
