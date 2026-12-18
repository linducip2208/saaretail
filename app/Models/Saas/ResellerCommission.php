<?php

namespace App\Models\Saas;

class ResellerCommission extends SaasModel
{
    protected $fillable = [
        'reseller_id', 'tenant_id', 'subscription_invoice_id', 'amount', 'rate', 'status', 'approved_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'paid_at' => 'datetime', 'rate' => 'decimal:2'];
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
