<?php

namespace App\Models\Saas;



class Subscription extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'plan_id', 'billing_cycle', 'status',
        'trial_ends_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices()
    {
        return $this->hasMany(SubscriptionInvoice::class, 'subscription_id');
    }

    public function isBillable(): bool
    {
        return in_array($this->status, ['active', 'past_due'], true);
    }
}
