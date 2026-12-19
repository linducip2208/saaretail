<?php

namespace App\Models\Saas;

class SaasCmsPageRevision extends SaasModel
{
    protected $fillable = [
        'page_id', 'title', 'content', 'cover_image_url', 'template', 'author_name',
        'tags', 'meta_title', 'meta_description', 'sort_order', 'show_in_menu',
        'changed_by_saas_user_id',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'show_in_menu' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function page()
    {
        return $this->belongsTo(SaasCmsPage::class, 'page_id');
    }
}
