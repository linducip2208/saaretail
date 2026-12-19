<?php

namespace App\Models\Saas;

class SaasRedirect extends SaasModel
{
    protected $fillable = ['source_path', 'target_url', 'status_code', 'active', 'hits'];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'active' => 'boolean',
            'hits' => 'integer',
        ];
    }
}
