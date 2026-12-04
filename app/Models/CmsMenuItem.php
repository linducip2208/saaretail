<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsMenuItem extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        // Cegah item menjadi induk bagi dirinya sendiri (siklus).
        static::saving(function (CmsMenuItem $item) {
            if ($item->parent_id && $item->getKey() && (int) $item->parent_id === (int) $item->getKey()) {
                $item->parent_id = null;
            }
        });
    }

    protected $fillable = [
        'menu_id', 'parent_id', 'label', 'url', 'target',
        'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(CmsMenu::class, 'menu_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }
}
