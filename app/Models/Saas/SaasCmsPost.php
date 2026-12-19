<?php

namespace App\Models\Saas;

class SaasCmsPost extends SaasModel
{
    protected $fillable = [
        'category_id', 'slug', 'title', 'excerpt', 'content', 'cover_image_url',
        'author_name', 'tags', 'meta_title', 'meta_description', 'status',
        'published_at', 'featured', 'views',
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

    public function category()
    {
        return $this->belongsTo(SaasCmsCategory::class, 'category_id');
    }

    public function revisions()
    {
        return $this->hasMany(SaasCmsPostRevision::class, 'post_id');
    }

    public function isPublished(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true)
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', ['published', 'scheduled'])
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
