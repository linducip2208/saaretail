<?php

namespace App\Models\Saas;

class SaasNotificationTemplate extends SaasModel
{
    protected $fillable = ['event', 'channel', 'subject', 'body', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
