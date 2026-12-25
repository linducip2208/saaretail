<?php

namespace App\Services\Saas;

use App\Models\Saas\SaasCmsPage;
use App\Models\Saas\SaasCmsPost;

/**
 * Audit SEO ringan untuk konten CMS (halaman & artikel):
 * kelengkapan meta title/description, cover, panjang konten, dan duplikasi judul SEO.
 */
class CmsSeoAuditService
{
    public const TITLE_MIN = 20;
    public const TITLE_MAX = 60;
    public const DESC_MIN = 50;
    public const DESC_MAX = 160;
    public const CONTENT_MIN_WORDS = 100;

    /** @return array{items: array<int,array<string,mixed>>, summary: array<string,int>} */
    public function audit(): array
    {
        $raw = [];
        foreach (SaasCmsPage::orderBy('title')->get() as $page) {
            $raw[] = [
                'type' => 'Halaman',
                'id' => $page->getKey(),
                'title' => (string) $page->title,
                'slug' => (string) $page->slug,
                'status' => (string) $page->status,
                'meta_title' => trim((string) $page->meta_title),
                'meta_description' => trim((string) $page->meta_description),
                'cover' => trim((string) $page->cover_image_url),
                'content' => (string) $page->content,
            ];
        }
        foreach (SaasCmsPost::orderBy('title')->get() as $post) {
            $raw[] = [
                'type' => 'Artikel',
                'id' => $post->getKey(),
                'title' => (string) $post->title,
                'slug' => (string) $post->slug,
                'status' => (string) $post->status,
                'meta_title' => trim((string) $post->meta_title),
                'meta_description' => trim((string) $post->meta_description),
                'cover' => trim((string) $post->cover_image_url),
                'content' => (string) ($post->content ?: $post->excerpt),
            ];
        }

        $duplicateTitles = collect($raw)
            ->filter(fn ($r) => $r['meta_title'] !== '')
            ->map(fn ($r) => mb_strtolower($r['meta_title']))
            ->countBy()
            ->filter(fn ($n) => $n > 1)
            ->keys()
            ->all();

        $items = [];
        $withIssues = 0;
        $perfect = 0;

        foreach ($raw as $row) {
            $issues = [];
            $score = 100;
            $metaTitle = $row['meta_title'] !== '' ? $row['meta_title'] : $row['title'];
            $metaLen = mb_strlen($metaTitle);
            if ($row['meta_title'] === '') {
                $issues[] = 'Meta title kosong (memakai judul halaman).';
                $score -= 10;
            }
            if ($metaLen < self::TITLE_MIN) {
                $issues[] = 'Meta title terlalu pendek (< '.self::TITLE_MIN.' karakter).';
                $score -= 5;
            } elseif ($metaLen > self::TITLE_MAX) {
                $issues[] = 'Meta title terlalu panjang (> '.self::TITLE_MAX.' karakter).';
                $score -= 5;
            }
            $descLen = mb_strlen($row['meta_description']);
            if ($descLen === 0) {
                $issues[] = 'Meta description kosong.';
                $score -= 15;
            } elseif ($descLen < self::DESC_MIN || $descLen > self::DESC_MAX) {
                $issues[] = 'Meta description di luar '.self::DESC_MIN.'-'.self::DESC_MAX.' karakter.';
                $score -= 10;
            }
            if ($row['cover'] === '') {
                $issues[] = 'Gambar cover/OG belum diisi.';
                $score -= 10;
            }
            $words = str_word_count(strip_tags($row['content']));
            if ($words < self::CONTENT_MIN_WORDS) {
                $issues[] = 'Konten tipis (< '.self::CONTENT_MIN_WORDS.' kata).';
                $score -= 15;
            }
            if ($row['meta_title'] !== '' && in_array(mb_strtolower($row['meta_title']), $duplicateTitles, true)) {
                $issues[] = 'Meta title duplikat dengan konten lain.';
                $score -= 10;
            }
            $score = max(0, $score);
            if ($issues !== []) {
                $withIssues++;
            } else {
                $perfect++;
            }
            $items[] = $row + [
                'score' => $score,
                'issues' => $issues,
                'meta_title_length' => $metaLen,
                'meta_description_length' => $descLen,
                'word_count' => $words,
            ];
        }

        usort($items, fn ($a, $b) => $a['score'] <=> $b['score']);

        return [
            'items' => $items,
            'summary' => [
                'total' => count($items),
                'perfect' => $perfect,
                'with_issues' => $withIssues,
                'average' => $items === [] ? 0 : (int) round(array_sum(array_column($items, 'score')) / count($items)),
            ],
        ];
    }
}
