<?php

namespace App\Models\Saas;

class SaasCmsMedia extends SaasModel
{
    protected $fillable = ['filename', 'url', 'mime', 'size', 'alt', 'uploaded_by_saas_user_id'];
}
