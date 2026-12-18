<?php

namespace App\Models\Saas;

class EventOutbox extends SaasModel
{
    protected $table = 'event_outbox';

    protected $fillable = [
        'event_id', 'event_type', 'event_version', 'company_tenant_id', 'product_tenant_id',
        'product_id', 'payload', 'correlation_id', 'status', 'attempts', 'available_at',
        'last_error', 'delivered_at',
    ];

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'delivered_at' => 'datetime', 'payload' => 'array'];
    }
}
