<?php

namespace App\Models\Saas;

class SaasCmsBanner extends SaasModel
{
    protected $fillable = ['title', 'subtitle', 'image_url', 'link_url', 'position', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
