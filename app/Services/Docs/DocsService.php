<?php

namespace App\Services\Docs;

use Illuminate\Support\Str;

/**
 * Memuat dokumentasi publik dari resources/docs/{section}/{slug}.md.
 *
 * Front matter sederhana (key: value di antara ---), shortcode [shot:nama|caption|url]
 * untuk screenshot asli dengan frame browser, dan TOC otomatis dari heading h2/h3.
 */
class DocsService
{
    /** @var array<int,array<string,mixed>>|null */
    private ?array $articlesCache = null;

    /** @return array<string,array<string,mixed>> */
    public function sections(): array
    {
        return config('docs.sections', []);
    }

    /** @return array<string,mixed>|null */
    public function section(string $key): ?array
    {
        $sections = $this->sections();
        if (! isset($sections[$key])) {
            return null;
        }

        return array_merge($sections[$key], [
            'key' => $key,
            'articles' => $this->articlesBySection($key),
        ]);
    }

    /** @return array<int,array<string,mixed>> */
    public function articlesBySection(string $key): array
    {
        return array_values(array_filter($this->articles(), fn (array $a): bool => $a['section'] === $key));
    }

    /** @return array<int,array<string,mixed>> */
    public function articles(): array
    {
        if ($this->articlesCache !== null) {
            return $this->articlesCache;
        }

        $root = resource_path('docs');
        $sections = $this->sections();
        $list = [];

        foreach ($sections as $sectionKey => $sectionMeta) {
            $dir = $root.DIRECTORY_SEPARATOR.$sectionKey;
            if (! is_dir($dir)) {
                continue;
            }
            foreach (glob($dir.DIRECTORY_SEPARATOR.'*.md') ?: [] as $file) {
                $doc = $this->parseFile($file, $sectionKey, $sectionMeta);
                if ($doc !== null) {
                    $list[] = $doc;
                }
            }
        }

        usort($list, function (array $a, array $b): int {
            return [$a['section_order'], $a['order'], $a['slug']] <=> [$b['section_order'], $b['order'], $b['slug']];
        });

        return $this->articlesCache = $list;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function grouped(): array
    {
        $sections = $this->sections();
        $grouped = [];

        foreach ($sections as $key => $meta) {
            $grouped[] = array_merge($meta, [
                'key' => $key,
                'articles' => $this->articlesBySection($key),
            ]);
        }

        return $grouped;
    }

    /** @return array<string,mixed>|null */
    public function find(string $section, string $slug): ?array
    {
        foreach ($this->articles() as $article) {
            if ($article['section'] === $section && $article['slug'] === $slug) {
                return $article;
            }
        }

        return null;
    }

    /** @return array{prev:?array,next:?array} */
    public function neighbors(string $section, string $slug): array
    {
        $articles = $this->articles();
        $index = null;
        foreach ($articles as $i => $article) {
            if ($article['section'] === $section && $article['slug'] === $slug) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            return ['prev' => null, 'next' => null];
        }

        return [
            'prev' => $articles[$index - 1] ?? null,
            'next' => $articles[$index + 1] ?? null,
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function search(string $query): array
    {
        $term = Str::lower(trim($query));
        if ($term === '') {
            return [];
        }

        $results = [];
        foreach ($this->articles() as $article) {
            $haystack = Str::lower($article['title'].' '.$article['description'].' '.$article['plain_text']);
            if (str_contains($haystack, $term)) {
                $results[] = $article;
            }
        }

        return $results;
    }

    public function screenshotCount(): int
    {
        $dir = public_path('docs/screenshots');
        if (! is_dir($dir)) {
            return 0;
        }

        return count(glob($dir.DIRECTORY_SEPARATOR.'*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []);
    }

    /** @return array<string,mixed>|null */
    private function parseFile(string $file, string $sectionKey, array $sectionMeta): ?array
    {
        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $meta = [];
        $body = $raw;

        if (preg_match('/^---\s*\n(.*?)\n---\s*\n/s', $raw, $m)) {
            foreach (preg_split('/\r?\n/', $m[1]) as $line) {
                if (! str_contains($line, ':')) {
                    continue;
                }
                [$key, $value] = explode(':', $line, 2);
                $meta[trim($key)] = trim(trim($value), "\"'");
            }
            $body = substr($raw, strlen($m[0]));
        }

        $slug = pathinfo($file, PATHINFO_FILENAME);
        $title = $meta['title'] ?? Str::headline($slug);
        $description = $meta['description'] ?? '';
        $rendered = $this->renderMarkdown($body);
        $plain = trim((string) preg_replace('/\s+/', ' ', strip_tags($rendered['html'])));

        return [
            'section' => $sectionKey,
            'section_title' => $sectionMeta['title'] ?? $sectionKey,
            'section_icon' => $sectionMeta['icon'] ?? 'book',
            'section_order' => array_search($sectionKey, array_keys($this->sections()), true) ?: 0,
            'slug' => $slug,
            'title' => $title,
            'description' => $description,
            'order' => (int) ($meta['order'] ?? 99),
            'updated' => $meta['updated'] ?? null,
            'html' => $rendered['html'],
            'toc' => $rendered['toc'],
            'plain_text' => $plain,
            'reading_time' => max(1, (int) ceil(str_word_count($plain) / 180)),
            'url' => route('docs.show', [$sectionKey, $slug]),
            'path' => route('docs.section', [$sectionKey], false).'/'.$slug,
        ];
    }

    /** @return array{html:string,toc:array<int,array<string,string|int>>} */
    private function renderMarkdown(string $body): array
    {
        // Shortcode screenshot asli: [shot:nama-file-atau-path|caption|url-halaman]
        $body = preg_replace_callback(
            '/\[shot:([^\]|]+)(?:\|([^\]|]*))?(?:\|([^\]]*))?\]/u',
            function (array $m): string {
                $name = trim($m[1]);
                $caption = trim($m[2] ?? '');
                $url = trim($m[3] ?? '');
                $src = str_starts_with($name, '/') ? $name : '/docs/screenshots/'.basename($name).'.jpg';
                if ($caption === '') {
                    $caption = 'Tampilan aplikasi SAARetail';
                }
                $frameUrl = $url !== '' ? $url : '/'.ltrim($src, '/');
                $safeCaption = e($caption);
                $safeUrl = e($frameUrl);
                $safeSrc = e($src);
                $dims = $this->shotDimensions($src);
                $dimsAttr = ' width="'.$dims[0].'" height="'.$dims[1].'"';

                return "\n\n<figure class=\"doc-shot\">"
                    .'<div class="doc-shot-window">'
                    .'<div class="doc-shot-bar"><span class="doc-shot-dots" aria-hidden="true"><i></i><i></i><i></i></span>'
                    .'<span class="doc-shot-url">'.$safeUrl.'</span></div>'
                    .'<button type="button" class="doc-shot-open" data-zoom-src="'.$safeSrc.'" data-zoom-alt="'.$safeCaption.'" aria-label="Perbesar screenshot: '.$safeCaption.'">'
                    .'<img src="'.$safeSrc.'" alt="'.$safeCaption.'"'.$dimsAttr.' loading="lazy" decoding="async">'
                    .'</button>'
                    .'</div>'
                    .'<figcaption>'.$safeCaption.'</figcaption>'
                    .'</figure>'."\n\n";
            },
            $body
        ) ?? $body;

        $html = Str::markdown($body, [
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
        ]);

        // Bungkus tabel agar bisa di-scroll di layar kecil.
        $html = preg_replace('/<table>(.*?)<\/table>/s', '<div class="doc-table-wrap"><table>$1</table></div>', $html) ?? $html;

        $toc = [];
        $usedIds = [];
        $html = preg_replace_callback('/<h([23])>(.*?)<\/h\1>/s', function (array $m) use (&$toc, &$usedIds): string {
            $level = (int) $m[1];
            $inner = $m[2];
            $text = trim(html_entity_decode(strip_tags($inner)));
            $base = Str::slug($text) ?: 'bagian';
            $id = $base;
            $n = 2;
            while (in_array($id, $usedIds, true)) {
                $id = $base.'-'.$n;
                $n++;
            }
            $usedIds[] = $id;
            $toc[] = ['level' => $level, 'id' => $id, 'title' => $text];

            return '<h'.$level.' id="'.e($id).'">'.$inner
                .'<a class="doc-anchor" href="#'.e($id).'" aria-label="Tautan ke bagian ini">#</a>'
                .'</h'.$level.'>';
        }, $html) ?? $html;

        return ['html' => $html, 'toc' => $toc];
    }

    /** @return array{0:int,1:int} Dimensi gambar untuk mencegah layout shift (CLS). */
    private function shotDimensions(string $src): array
    {
        $file = public_path(ltrim($src, '/'));
        $dims = is_file($file) ? @getimagesize($file) : false;
        if (is_array($dims) && ($dims[0] ?? 0) > 0 && ($dims[1] ?? 0) > 0) {
            return [(int) $dims[0], (int) $dims[1]];
        }

        return [1440, 900];
    }
}
