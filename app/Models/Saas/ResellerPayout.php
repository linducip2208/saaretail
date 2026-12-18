<?php

namespace App\Models\Saas;

class ResellerPayout extends SaasModel
{
    protected $fillable = ['reseller_id', 'amount', 'method', 'reference', 'notes', 'paid_at'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }
}
