<?php

namespace App\Models\Saas;

class SaasCmsPostRevision extends SaasModel
{
    protected $fillable = [
        'post_id', 'category_id', 'slug', 'title', 'excerpt', 'content', 'cover_image_url',
        'author_name', 'tags', 'meta_title', 'meta_description', 'status', 'published_at',
        'featured', 'views', 'changed_by_saas_user_id',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'published_at' => 'datetime',
            'featured' => 'boolean',
            'views' => 'integer',
        ];
    }

    public function post()
    {
        return $this->belongsTo(SaasCmsPost::class, 'post_id');
    }
}
