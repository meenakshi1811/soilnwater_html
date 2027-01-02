<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * The beginning of a piece of (clean) HTML, by how much of its text to keep. The rest is really
 * removed, not hidden.
 */
final class HtmlExcerpt
{
    public static function percent(string $html, int $percent): string
    {
        $document = new DOMDocument;
        $errors = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        $root = $loaded ? $document->getElementsByTagName('div')->item(0) : null;
        if (! $root) {
            return '';
        }

        $length = mb_strlen(trim((string) preg_replace('/\s+/u', ' ', $root->textContent)));
        $left = (int) floor($length * max(0, min(100, $percent)) / 100);
        self::cut($root, $left);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return trim($result);
    }

    /** Keeps the first $left characters of text under the node, and removes everything after them. */
    private static function cut(DOMNode $node, int &$left): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($left <= 0) {
                $node->removeChild($child);

                continue;
            }

            if ($child instanceof DOMText) {
                $text = (string) preg_replace('/\s+/u', ' ', $child->data);
                $length = mb_strlen(trim($text));
                if ($length > $left) {
                    $child->data = rtrim(mb_substr(ltrim($text), 0, $left)).'…';
                    $left = 0;
                } else {
                    $left -= $length;
                }
            } elseif ($child instanceof DOMElement) {
                self::cut($child, $left);
            }
        }
    }
}
