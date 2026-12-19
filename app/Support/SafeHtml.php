<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strict server-side HTML allowlist sanitizer for Lexical Editor rich text.
 * Blocks XSS vectors (<script>, <iframe>, on* handlers, javascript: URLs)
 * and clamps inline font-family & font-size styles to Volt Gym standards.
 */
final class SafeHtml
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'div', 'span',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'sub', 'sup', 'code', 'pre',
        'blockquote', 'ul', 'ol', 'li', 'a',
    ];

    /** @var list<string> */
    private const ALLOWED_FONTS = [
        'cairo',
        'ibm plex sans arabic',
        'tajawal',
        'inter',
        'barlow condensed',
        'arial',
        'sans-serif',
        'serif',
        'monospace',
    ];

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__volt_root__">'.$html.'</div></body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__volt_root__');
        if (! $root instanceof DOMElement) {
            return strip_tags($html);
        }

        self::cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        $trimmed = trim($output);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function plainExcerpt(?string $html, int $limit = 120): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit).'…' : $text;
    }

    private static function cleanNode(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            // Drop dangerous container tags with all their content
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'textarea', 'button', 'meta', 'link'], true)) {
                $parent->removeChild($child);

                continue;
            }

            // Unwrap disallowed non-dangerous tags (keep inner text/children)
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                self::cleanNode($child);
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            // Scrub attributes strictly
            $attrsToRemove = [];
            foreach ($child->attributes as $attr) {
                $attrName = strtolower($attr->name);
                if (str_starts_with($attrName, 'on')) {
                    $attrsToRemove[] = $attr->name;

                    continue;
                }

                if ($tag === 'a' && in_array($attrName, ['href', 'target', 'rel'], true)) {
                    continue;
                }

                if (in_array($attrName, ['style', 'dir'], true)) {
                    continue;
                }

                $attrsToRemove[] = $attr->name;
            }

            foreach ($attrsToRemove as $name) {
                $child->removeAttribute($name);
            }

            if ($child->hasAttribute('dir')) {
                $dir = strtolower(trim($child->getAttribute('dir')));
                if (! in_array($dir, ['rtl', 'ltr', 'auto'], true)) {
                    $child->removeAttribute('dir');
                }
            }

            if ($tag === 'a' && $child->hasAttribute('href')) {
                $href = trim($child->getAttribute('href'));
                $lower = strtolower(preg_replace('/\s+/', '', $href) ?? '');
                $isSafeScheme = str_starts_with($lower, 'https://')
                    || str_starts_with($lower, 'http://')
                    || str_starts_with($lower, 'mailto:')
                    || str_starts_with($lower, 'tel:');

                if (! $isSafeScheme) {
                    $child->removeAttribute('href');
                } else {
                    $child->setAttribute('rel', 'noopener noreferrer');
                    $child->setAttribute('target', '_blank');
                }
            }

            if ($child->hasAttribute('style')) {
                $safeStyle = self::sanitizeStyle($child->getAttribute('style'));
                if ($safeStyle === '') {
                    $child->removeAttribute('style');
                } else {
                    $child->setAttribute('style', $safeStyle);
                }
            }

            self::cleanNode($child);
        }
    }

    private static function sanitizeStyle(string $rawStyle): string
    {
        $allowed = [];
        foreach (explode(';', $rawStyle) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $declaration, 2));
            $prop = strtolower($prop);
            $valLower = strtolower($val);

            // Block url(), expression(), javascript: inside inline CSS
            if (preg_match('/url\s*\(|expression\s*\(|javascript:/i', $val)) {
                continue;
            }

            if ($prop === 'font-size' && preg_match('/^(\d{1,3}(?:\.\d+)?)\s*px$/i', $val, $m)) {
                $px = (int) round((float) $m[1]);
                $clamped = max(12, min(32, $px));
                $allowed[] = "font-size: {$clamped}px";
            } elseif ($prop === 'font-family') {
                $cleanFamily = trim(str_replace(["'", '"'], '', explode(',', $valLower)[0]));
                if (in_array($cleanFamily, self::ALLOWED_FONTS, true)) {
                    $escaped = preg_replace('/[^a-zA-Z0-9\s\-]/', '', trim(explode(',', $val)[0], " '\"")) ?? 'Cairo';
                    $allowed[] = "font-family: '{$escaped}', Cairo, sans-serif";
                }
            } elseif (in_array($prop, ['color', 'background-color'], true)
                && preg_match('/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\)|[a-z]{3,20})$/i', $val)) {
                $allowed[] = "{$prop}: {$val}";
            } elseif ($prop === 'text-align' && in_array($valLower, ['left', 'right', 'center', 'justify', 'start', 'end'], true)) {
                $allowed[] = "text-align: {$valLower}";
            } elseif ($prop === 'font-weight' && preg_match('/^(bold|normal|[1-9]00)$/i', $valLower)) {
                $allowed[] = "font-weight: {$valLower}";
            } elseif ($prop === 'font-style' && in_array($valLower, ['italic', 'normal'], true)) {
                $allowed[] = "font-style: {$valLower}";
            } elseif ($prop === 'text-decoration' && preg_match('/^(underline|line-through|none)$/i', $valLower)) {
                $allowed[] = "text-decoration: {$valLower}";
            }
        }

        return implode('; ', $allowed);
    }
}
