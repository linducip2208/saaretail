<?php

namespace App\Models\Concerns;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Shared behavior for CMS content models (pages, articles):
 * auto slug from title, HTML sanitization, published visibility scope.
 */
trait PublishesContent
{
    public static function bootPublishesContent(): void
    {
        static::saving(function ($model) {
            if (empty($model->slug) && ! empty($model->title)) {
                $model->slug = static::uniqueSlug($model->title, $model->getKey());
            }
            if (is_string($model->content ?? null)) {
                $model->content = HtmlSanitizer::clean($model->content);
            }
        });
    }

    protected static function uniqueSlug(string $title, mixed $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'konten';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    public function isVisible(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
