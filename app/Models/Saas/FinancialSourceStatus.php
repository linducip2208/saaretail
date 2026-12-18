<?php

namespace App\Models\Saas;

class FinancialSourceStatus extends SaasModel
{
    protected $table = 'financial_source_status';

    protected $fillable = [
        'company_tenant_id', 'product_tenant_id', 'product_id', 'outlet_id',
        'status_key', 'last_event_at', 'last_event_type', 'events_count',
    ];

    protected function casts(): array
    {
        return ['last_event_at' => 'datetime'];
    }
}
