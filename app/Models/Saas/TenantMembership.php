<?php

namespace App\Models\Saas;

class TenantMembership extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'global_user_id', 'role', 'active', 'invited_by', 'accepted_at',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'accepted_at' => 'datetime'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function user()
    {
        return $this->belongsTo(GlobalUser::class, 'global_user_id');
    }
}
