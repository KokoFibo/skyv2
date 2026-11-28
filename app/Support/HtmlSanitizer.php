<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list sanitizer for the rich text editor output (stored and rendered as HTML).
 */
class HtmlSanitizer
{
    private const TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'h1', 'h2', 'h3', 'h4',
        'ul', 'ol', 'li', 'blockquote', 'hr', 'a', 'mark', 'code', 'pre',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'colgroup', 'col',
    ];

    private const ATTRS = ['style', 'href', 'target', 'rel', 'colspan', 'rowspan', 'colwidth', 'data-colwidth'];

    private const STYLE_PROPS = [
        'color', 'background-color', 'font-family', 'font-size', 'font-weight', 'font-style',
        'text-decoration', 'text-align', 'width', 'min-width', 'height', 'vertical-align',
        'border', 'border-color', 'border-width', 'border-style', 'padding',
    ];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="root">'.$html.'</div>', LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementById('root');
        if (! $root) {
            return strip_tags($html);
        }

        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        // An editor with no content still emits an empty paragraph
        if (trim(strip_tags($out, '<table><img><hr>')) === '') {
            return null;
        }

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (! in_array($tag, self::TAGS, true)) {
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form'], true)) {
                    $node->removeChild($child);
                    continue;
                }
                // unwrap unknown tags but keep their (sanitized) children
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if (! in_array($name, self::ATTRS, true)) {
                    $child->removeAttribute($attr->name);
                } elseif ($name === 'style') {
                    $style = self::cleanStyle($attr->value);
                    $style === '' ? $child->removeAttribute('style') : $child->setAttribute('style', $style);
                } elseif ($name === 'href' && ! preg_match('#^(https?://|mailto:|tel:|/|\#)#i', trim($attr->value))) {
                    $child->removeAttribute('href');
                }
            }

            if ($tag === 'a') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            self::walk($child);
        }
    }

    private static function cleanStyle(string $style): string
    {
        $safe = [];
        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $decl, 2));
            $prop = strtolower($prop);

            if (! in_array($prop, self::STYLE_PROPS, true)) {
                continue;
            }
            if (preg_match('/url\s*\(|expression|javascript:|@import|[<>{}\\\\]/i', $value)) {
                continue;
            }
            if (! preg_match('/^[\w\s#%.,\'"()\-]+$/u', $value)) {
                continue;
            }
            $safe[] = "$prop: $value";
        }

        return implode('; ', $safe);
    }
}
