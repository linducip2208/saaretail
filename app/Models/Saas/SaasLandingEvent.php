<?php

namespace App\Models\Saas;

class SaasLandingEvent extends SaasModel
{
    protected $fillable = [
        'visitor_id', 'event', 'path', 'url', 'referrer',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'lead_id', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'lead_id' => 'integer',
        ];
    }

    public function lead()
    {
        return $this->belongsTo(SaasLead::class, 'lead_id');
    }
}
