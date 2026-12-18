<?php

namespace App\Services\Saas;

use Illuminate\Support\Str;

class CmsService
{
    public const ALLOWED_TAGS = '<p><br><strong><em><b><i><h2><h3><h4><ul><ol><li><a><blockquote><code><pre><img><table><thead><tbody><tr><th><td><hr>';

    public function sanitize(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }
        $clean = strip_tags($html, self::ALLOWED_TAGS);
        // Hapus atribut event handler (onclick, onerror, dst).
        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? '';
        // Netralkan URL javascript:/data: pada href/src.
        $clean = preg_replace('/(href|src)\s*=\s*("|\')\s*(javascript|data|vbscript):[^"\']*\2/i', '$1="#"', $clean) ?? '';

        return $clean;
    }

    public function uniqueSlug(string $source, string $modelClass, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $i = 1;
        while ($modelClass::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }

    public function normalizeTags(?string $tags): ?array
    {
        if ($tags === null || trim($tags) === '') {
            return null;
        }
        $items = array_values(array_unique(array_filter(array_map(fn ($t) => trim($t), explode(',', $tags)))));
        if (in_array('', $items, true)) {
            $items = array_values(array_filter($items));
        }

        return $items ?: null;
    }

    /** @return array{published_at: mixed, status: string} */
    public function resolvePublishState(string $status, ?string $publishedAt, ?\DateTimeInterface $existing = null): array
    {
        if ($status === 'published') {
            return ['status' => 'published', 'published_at' => $existing ?: now()];
        }
        if ($status === 'scheduled') {
            return ['status' => 'scheduled', 'published_at' => $publishedAt ?: now()];
        }

        return ['status' => 'draft', 'published_at' => null];
    }
}
