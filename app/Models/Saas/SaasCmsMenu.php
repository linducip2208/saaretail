<?php

namespace App\Models\Saas;

class SaasCmsMenu extends SaasModel
{
    protected $fillable = ['key', 'name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function items()
    {
        return $this->hasMany(SaasCmsMenuItem::class, 'menu_id')->orderBy('sort_order')->orderBy('id');
    }
}
