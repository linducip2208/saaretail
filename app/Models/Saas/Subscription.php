<?php

namespace App\Models\Saas;



class Subscription extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'plan_id', 'scheduled_plan_id', 'scheduled_billing_cycle', 'scheduled_at',
        'billing_cycle', 'auto_renew', 'status', 'trial_ends_at', 'current_period_ends_at',
        'grace_ends_at', 'dunning_attempts', 'last_dunning_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'last_dunning_at' => 'datetime',
            'auto_renew' => 'boolean',
        ];
    }

    public function scheduledPlan()
    {
        return $this->belongsTo(Plan::class, 'scheduled_plan_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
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
