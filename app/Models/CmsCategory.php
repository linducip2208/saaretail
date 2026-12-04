<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CmsCategory extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (CmsCategory $category) {
            if (empty($category->slug) && ! empty($category->name)) {
                $base = Str::slug($category->name) ?: 'kategori';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->when($category->getKey(), fn ($q) => $q->where('id', '!=', $category->getKey()))->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $category->slug = $slug;
            }
        });
    }

    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function articles()
    {
        return $this->hasMany(CmsArticle::class, 'category_id');
    }
}
