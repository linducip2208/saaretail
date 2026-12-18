<?php

namespace App\Models\Saas;

class SaasCmsPage extends SaasModel
{
    protected $fillable = [
        'slug', 'title', 'content', 'meta_title', 'meta_description', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && ($this->published_at === null || $this->published_at->isPast());
    }
}
