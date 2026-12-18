<?php

namespace App\Models\Saas;

class CompanyWebhook extends SaasModel
{
    protected $fillable = ['tenant_id', 'url', 'secret_enc', 'events', 'active', 'last_status', 'last_called_at', 'last_error'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'events' => 'array', 'last_called_at' => 'datetime'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
