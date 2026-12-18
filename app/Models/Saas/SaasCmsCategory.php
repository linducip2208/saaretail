<?php

namespace App\Models\Saas;

class SaasCmsCategory extends SaasModel
{
    protected $fillable = ['slug', 'name', 'description', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function posts()
    {
        return $this->hasMany(SaasCmsPost::class, 'category_id');
    }
}
