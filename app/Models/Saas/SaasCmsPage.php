<?php

namespace App\Models\Saas;

class SaasCmsPage extends SaasModel
{
    protected $fillable = [
        'slug', 'title', 'content', 'cover_image_url', 'template', 'author_name', 'tags',
        'meta_title', 'meta_description', 'status', 'published_at', 'sort_order', 'show_in_menu',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'tags' => 'array', 'show_in_menu' => 'boolean'];
    }

    public function isPublished(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true)
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function revisions()
    {
        return $this->hasMany(SaasCmsPageRevision::class, 'page_id')->latest('id');
    }
}
