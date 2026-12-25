<?php

namespace App\Models\Saas;

class TenantWallet extends SaasModel
{
    protected $fillable = ['tenant_id', 'balance'];

    protected function casts(): array
    {
        return ['balance' => 'integer'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function transactions()
    {
        return $this->hasMany(TenantWalletTransaction::class, 'tenant_id', 'tenant_id')->latest('id');
    }
}
