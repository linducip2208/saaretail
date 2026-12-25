<?php

namespace App\Models\Saas;

class TenantWalletTransaction extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'type', 'amount', 'balance_after', 'reference', 'note', 'created_by_saas_user_id',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'balance_after' => 'integer'];
    }
}
