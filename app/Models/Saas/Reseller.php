<?php

namespace App\Models\Saas;

class Reseller extends SaasModel
{
    protected $fillable = [
        'user_id', 'name', 'code', 'email', 'phone', 'commission_percent', 'active',
        'brand_name', 'logo_url', 'primary_color', 'email_from_name',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'commission_percent' => 'decimal:2'];
    }

    public function user()
    {
        return $this->belongsTo(SaasUser::class, 'user_id');
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'reseller_id');
    }

    public function commissions()
    {
        return $this->hasMany(ResellerCommission::class);
    }

    public function payouts()
    {
        return $this->hasMany(ResellerPayout::class);
    }
}
