<?php

namespace App\Models\Saas;

class SaasCmsMenuItem extends SaasModel
{
    protected $fillable = ['menu_id', 'parent_id', 'label', 'url', 'sort_order', 'target', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function menu()
    {
        return $this->belongsTo(SaasCmsMenu::class, 'menu_id');
    }
}
