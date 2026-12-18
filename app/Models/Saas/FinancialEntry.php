<?php

namespace App\Models\Saas;

class FinancialEntry extends SaasModel
{
    protected $fillable = [
        'company_tenant_id', 'product_tenant_id', 'product_id', 'outlet_id', 'entry_type',
        'amount', 'currency', 'occurred_on', 'period', 'source_event_id', 'source_event_type',
        'entry_key', 'metadata',
    ];

    protected function casts(): array
    {
        return ['occurred_on' => 'date:Y-m-d', 'amount' => 'decimal:2', 'metadata' => 'array'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
