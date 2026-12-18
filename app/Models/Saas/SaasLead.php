<?php

namespace App\Models\Saas;

class SaasLead extends SaasModel
{
    protected $fillable = ['name', 'email', 'phone', 'company', 'message', 'source', 'status'];
}
