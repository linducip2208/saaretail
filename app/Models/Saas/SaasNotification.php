<?php

namespace App\Models\Saas;

class SaasNotification extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'global_user_id', 'saas_user_id', 'event', 'channel', 'recipient',
        'title', 'body', 'status', 'attempts', 'payload', 'error', 'sent_at',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'payload' => 'array'];
    }
}
