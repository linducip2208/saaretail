<?php

namespace App\Models\Saas;

class SaasLead extends SaasModel
{
    protected $fillable = [
        'name', 'email', 'phone', 'company', 'message', 'source', 'status',
        'notes', 'assigned_to_saas_user_id', 'contacted_at',
    ];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime'];
    }
}
