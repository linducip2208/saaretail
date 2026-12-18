<?php

namespace App\Models\Saas;

class EventInbox extends SaasModel
{
    protected $table = 'event_inbox';

    protected $fillable = [
        'consumer', 'event_id', 'event_type', 'event_version', 'company_tenant_id',
        'product_tenant_id', 'product_id', 'payload', 'correlation_id', 'status',
        'attempts', 'last_error', 'processed_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'processed_at' => 'datetime'];
    }
}
