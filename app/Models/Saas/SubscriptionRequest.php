<?php

namespace App\Models\Saas;

class SubscriptionRequest extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'type', 'plan_id', 'addon_id', 'billing_cycle', 'note', 'status',
        'reviewed_by_saas_user_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function addon()
    {
        return $this->belongsTo(PlanAddon::class, 'addon_id');
    }
}
