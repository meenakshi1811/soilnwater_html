<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Edu Exchange's description box: its toolbar (partials/editor, edu-exchange.js) writes a few plain
 * marks into the text, shown here as formatting. Everything is escaped first, so a description can
 * never carry its own HTML or scripts.
 *
 *   **bold**   *italic*   ++underline++   [text](https://link)
 *   lines starting "- " (bulleted list) or "1. " (numbered list)
 */
final class EduRichText
{
    public static function render(?string $text): HtmlString
    {
        $lines = preg_split('/\R/', trim((string) $text)) ?: [];
        $html = '';
        $list = null; // 'ul' | 'ol' while inside a list
        $paragraph = [];

        $flushParagraph = function () use (&$paragraph, &$html): void {
            if ($paragraph !== []) {
                $html .= '<p>'.implode('<br>', $paragraph).'</p>';
                $paragraph = [];
            }
        };
        $closeList = function () use (&$list, &$html): void {
            if ($list !== null) {
                $html .= '</'.$list.'>';
                $list = null;
            }
        };

        foreach ($lines as $line) {
            $line = rtrim($line);
            if (preg_match('/^\s*[-*•]\s+(.+)$/u', $line, $m)) {
                $flushParagraph();
                if ($list !== 'ul') {
                    $closeList();
                    $html .= '<ul>';
                    $list = 'ul';
                }
                $html .= '<li>'.self::inline($m[1]).'</li>';
            } elseif (preg_match('/^\s*\d+[.)]\s+(.+)$/u', $line, $m)) {
                $flushParagraph();
                if ($list !== 'ol') {
                    $closeList();
                    $html .= '<ol>';
                    $list = 'ol';
                }
                $html .= '<li>'.self::inline($m[1]).'</li>';
            } elseif (trim($line) === '') {
                $closeList();
                $flushParagraph();
            } else {
                $closeList();
                $paragraph[] = self::inline($line);
            }
        }
        $closeList();
        $flushParagraph();

        return new HtmlString($html);
    }

    /** The text without the marks (cards, previews, meta descriptions) */
    public static function plain(?string $text, ?int $limit = null): string
    {
        $plain = (string) $text;
        $plain = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/u', '$1', $plain);
        $plain = preg_replace('/\*\*(.+?)\*\*|\+\+(.+?)\+\+/u', '$1$2', $plain);
        $plain = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '$1', $plain);
        $plain = preg_replace('/^\s*(?:[-*•]|\d+[.)])\s+/mu', '', $plain);
        $plain = trim(preg_replace('/\s+/u', ' ', $plain));

        return $limit ? Str::limit($plain, $limit) : $plain;
    }

    private static function inline(string $text): string
    {
        $text = e($text);
        // [text](https://…): only web links, opened in a new tab
        $text = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)&]+(?:&amp;[^\s)&]+)*)\)/u', function (array $m): string {
            return '<a href="'.$m[2].'" target="_blank" rel="nofollow noopener noreferrer ugc">'.$m[1].'</a>';
        }, $text);
        $text = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $text);
        $text = preg_replace('/\+\+(.+?)\+\+/u', '<u>$1</u>', $text);

        return preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '<em>$1</em>', $text);
    }
}
