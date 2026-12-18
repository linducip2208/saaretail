<?php

namespace App\Models\Saas;

class SaasNotificationPreference extends SaasModel
{
    protected $fillable = ['user_type', 'user_id', 'event', 'channel', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
