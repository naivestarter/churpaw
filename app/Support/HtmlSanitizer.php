<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Cleans editor HTML down to a small safe allow-list (headings, lists, quotes, bold/italic, links).
 * Everything else is unwrapped; scripts, styles, frames and all attributes except a link's href are dropped.
 */
class HtmlSanitizer
{
    private const ALLOWED = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'strong', 'em', 'a', 'br'];
    private const RENAME = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form', 'textarea', 'select', 'button', 'input', 'link', 'meta'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body><div id="root">'.$html.'</div></body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $root = $doc->getElementById('root');
        static::walk($root, $doc);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        // tidy: drop empty paragraphs, wrap stray text in <p>
        $out = preg_replace('~<p>(\s|&nbsp;|<br\s*/?>)*</p>~i', '', $out);

        return trim($out);
    }

    private static function walk(DOMNode $node, DOMDocument $doc): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }

            static::walk($child, $doc);   // clean children first

            $tag = self::RENAME[$tag] ?? $tag;
            if (! in_array($tag, self::ALLOWED, true)) {
                static::unwrap($child);

                continue;
            }

            if ($tag !== strtolower($child->tagName)) {
                $new = $doc->createElement($tag);
                while ($child->firstChild) {
                    $new->appendChild($child->firstChild);
                }
                $node->replaceChild($new, $child);
                $child = $new;
            }

            $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
            while ($child->attributes->length) {
                $child->removeAttributeNode($child->attributes->item(0));
            }
            if ($tag === 'a') {
                if (preg_match('~^(https?://|mailto:|tel:|/|#)~i', $href)) {
                    $child->setAttribute('href', $href);
                    if (preg_match('~^https?://~i', $href)) {
                        $child->setAttribute('rel', 'noopener');
                    }
                } else {
                    static::unwrap($child);
                }
            }
        }
    }

    private static function unwrap(DOMElement $el): void
    {
        $parent = $el->parentNode;
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }

    /** Plain text length, for "is the body actually empty?" checks. */
    public static function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
