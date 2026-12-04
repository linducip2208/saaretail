<?php

namespace App\Support;

/**
 * Single HTML sanitizer for CMS/blog content.
 * Mirrors the BlogPost saving filter so CMS output stays consistent.
 */
class HtmlSanitizer
{
    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $clean = preg_replace('#<script.*?>.*?</script>#is', '', $html);
        $clean = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean ?? '');
        $clean = preg_replace('/(href|src)\s*=\s*(["\']?)\s*javascript:[^"\']*\2/i', '$1=$2#$2', $clean ?? '');

        return strip_tags($clean ?? '', '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a><img><table><thead><tbody><tr><th><td><pre><code><hr>');
    }

    /**
     * Inline headline: hanya <br>, <span>, <strong>, <em>.
     * Atribut selain class/style dibuang; event handler dibuang.
     */
    public static function cleanInline(?string $html): string
    {
        $clean = preg_replace('#<script.*?>.*?</script>#is', '', (string) $html);
        $clean = strip_tags($clean ?? '', '<br><span><strong><em>');
        $clean = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean ?? '');
        $clean = preg_replace_callback('/<(span|strong|em)\s+([^>]*?)>/i', function ($m) {
            $attrs = '';
            if (preg_match('/\bclass\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', $m[2], $mm)) {
                $attrs .= ' class='.$mm[1];
            }
            if (preg_match('/\bstyle\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', $m[2], $mm)) {
                $style = trim($mm[1], '"\'');
                if (! preg_match('/(expression|javascript|url\s*\()/i', $style)) {
                    $attrs .= ' style="'.htmlspecialchars($style, ENT_QUOTES).'"';
                }
            }

            return '<'.$m[1].$attrs.'>';
        }, $clean ?? '');

        return trim((string) $clean);
    }
}
