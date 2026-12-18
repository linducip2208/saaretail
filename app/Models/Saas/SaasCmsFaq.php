<?php

namespace App\Models\Saas;

class SaasCmsFaq extends SaasModel
{
    protected $fillable = ['category', 'question', 'answer', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
