<?php

namespace App\Models\Saas;

class SaasLead extends SaasModel
{
    protected $fillable = [
        'name', 'email', 'phone', 'company', 'message', 'source', 'status',
        'notes', 'assigned_to_saas_user_id', 'contacted_at',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'referrer', 'landing_page', 'visitor_id',
    ];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime'];
    }
}
