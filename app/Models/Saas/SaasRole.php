<?php

namespace App\Models\Saas;



class SaasRole extends SaasModel
{
    protected $fillable = ['slug', 'name'];

    public function permissions()
    {
        return $this->hasMany(SaasRolePermission::class, 'saas_role_id');
    }

    public function users()
    {
        return $this->hasMany(SaasUser::class, 'saas_role_id');
    }
}
