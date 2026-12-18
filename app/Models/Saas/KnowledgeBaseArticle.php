<?php

namespace App\Models\Saas;

class KnowledgeBaseArticle extends SaasModel
{
    protected $fillable = ['slug', 'title', 'category', 'body', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
