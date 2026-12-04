<?php

namespace App\Support;

/**
 * Sanitasi SVG yang diunggah (logo/brand) agar aman disajikan langsung.
 *
 * Menolak: XML tidak valid, root bukan <svg>, <script>, handler `on*`,
 * URL `javascript:`/`data:text/html`, elemen aktif (`foreignObject`,
 * `iframe`, `audio`, `video`, `animate` dengan href eksternal),
 * referensi eksternal (http/https) yang membocorkan referrer.
 * Mengembalikan string SVG bersih atau null bila tidak aman.
 */
class SvgSanitizer
{
    public static function clean(string $svg): ?string
    {
        if (strlen($svg) > 2 * 1024 * 1024) {
            return null;
        }
        // Tolak mentah: DOCTYPE/ENTITY = vektor XXE & billion-laughs.
        // ENTITY tidak pernah dibutuhkan untuk logo.
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $svg)) {
            return null;
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        // Tanpa LIBXML_NOENT: entitas TIDAK di-expand (anti XXE/DoS).
        // NONET: blokir fetch jaringan saat parsing.
        $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $ok) {
            return null;
        }

        $root = $doc->documentElement;
        if (! $root || strtolower($root->localName) !== 'svg') {
            return null;
        }

        $xp = new \DOMXPath($doc);

        // Elemen aktif/animasi — hapus seluruhnya. <use>/<image> dengan
        // href eksternal/berbahaya dibersihkan di pass atribut di bawah;
        // <animate*> dihapus karena bisa memuat href jarak jauh.
        foreach (['script', 'foreignobject', 'iframe', 'audio', 'video', 'handler', 'listener', 'animate', 'animateTransform', 'animateMotion', 'set'] as $tag) {
            foreach (iterator_to_array($xp->query('//*[translate(local-name(), "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")="' . $tag . '"]')) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        /** @var \DOMElement $el */
        foreach ($xp->query('//*') as $el) {
            $drop = [];
            $urlAttrs = [];
            foreach ($el->attributes ?? [] as $attr) {
                $name = strtolower(preg_replace('/\s+/', '', $attr->nodeName));
                // Namespace (mis. xlink:href) dinormalisasi via localName.
                $local = strtolower($attr->localName ?? $attr->nodeName);
                if (str_starts_with($name, 'on')) {
                    $drop[] = $attr->nodeName;
                }
                if (in_array($local, ['href', 'src', 'background', 'action', 'formaction', 'poster', 'data', 'lowsrc'], true)) {
                    $urlAttrs[] = $attr->nodeName;
                }
            }
            foreach ($drop as $name) {
                $el->removeAttribute($name);
            }

            // Bersihkan URL berbahaya pada ATRIBUT APA PUN yang bernilai URL.
            foreach ($urlAttrs as $urlAttr) {
                $v = trim($el->getAttribute($urlAttr));
                $lower = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $v));
                if ($lower === ''
                    || str_starts_with($lower, 'javascript:')
                    || str_starts_with($lower, 'data:text/html')
                    || str_starts_with($lower, 'vbscript:')
                    || str_starts_with($lower, 'http://')
                    || str_starts_with($lower, 'https://')
                    || str_starts_with($lower, '//')) {
                    $el->removeAttribute($urlAttr);
                }
            }

            // Style: buang properti ekspresi/behavior/binding/url jarak jauh.
            // (fill:url(#grad) internal tetap diizinkan.)
            if ($el->hasAttribute('style')) {
                $style = (string) $el->getAttribute('style');
                if (preg_match('/expression\s*\(|javascript\s*:|behaviour|behavior\s*:|-moz-binding/i', $style)
                    || preg_match('/url\s*\(\s*["\']?\s*(https?:|\/\/|data:text\/html)/i', $style)) {
                    $el->removeAttribute('style');
                }
            }
        }

        // Hapus <style> yang memuat ekspresi/URL jarak jauh berbahaya.
        foreach (iterator_to_array($xp->query('//*[local-name()="style"]')) as $styleNode) {
            if (preg_match('/expression\s*\(|javascript\s*:|behaviour|behavior\s*:|-moz-binding/i', $styleNode->textContent)
                || preg_match('/url\s*\(\s*["\']?\s*(https?:|\/\/|data:text\/html)/i', $styleNode->textContent)) {
                $styleNode->parentNode?->removeChild($styleNode);
            }
        }

        $clean = $doc->saveXML($root);
        if (! $clean || strlen($clean) > 2 * 1024 * 1024) {
            return null;
        }

        return $clean;
    }
}
