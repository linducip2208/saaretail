<?php

namespace App\Models;

use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsPage extends Model
{
    use HasFactory, PublishesContent, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'status', 'published_at',
        'seo_title', 'seo_description', 'og_image', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
