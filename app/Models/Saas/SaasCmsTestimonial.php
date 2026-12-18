<?php

namespace App\Models\Saas;

class SaasCmsTestimonial extends SaasModel
{
    protected $fillable = ['name', 'role', 'company', 'quote', 'avatar_url', 'rating', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'rating' => 'integer'];
    }
}
