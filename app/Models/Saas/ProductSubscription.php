<?php

namespace App\Models\Saas;

class ProductSubscription extends SaasModel
{
    protected $table = 'product_subscriptions';

    protected $fillable = [
        'tenant_id', 'product_slug', 'product_plan_id', 'billing_cycle', 'status',
        'trial_ends_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at',
        'scheduled_plan_id', 'scheduled_billing_cycle', 'scheduled_at', 'auto_renew', 'last_invoice_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'last_invoice_at' => 'datetime',
            'auto_renew' => 'boolean',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan()
    {
        return $this->belongsTo(ProductPlan::class, 'product_plan_id');
    }

    public function scheduledPlan()
    {
        return $this->belongsTo(ProductPlan::class, 'scheduled_plan_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_slug', 'slug');
    }

    public function seats()
    {
        return $this->hasMany(ProductBranchSeat::class, 'product_subscription_id');
    }

    public function activeSeats()
    {
        return $this->seats()->where('status', 'active');
    }

    public function isUsable(): bool
    {
        if (! in_array($this->status, ['trial', 'active', 'past_due'], true)) {
            return false;
        }
        if ($this->status === 'trial' && $this->trial_ends_at && $this->trial_ends_at->isPast()) {
            return false;
        }
        if ($this->status === 'past_due' && $this->grace_ends_at && $this->grace_ends_at->isPast()) {
            return false;
        }

        return true;
    }
}
