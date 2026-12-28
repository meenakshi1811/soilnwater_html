<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Pictures pasted into the editor (e.g. from Word) arrive inside the text itself, as
 * src="data:image/png;base64,...". A few photos make an article tens of megabytes, which the database,
 * the sanitizer and the visitor then load on every view. This saves each one as a file in
 * uploads/community-posts/inline, as a WebP no wider than an article needs, and puts its address in the
 * text instead.
 */
final class InlineImages
{
    /** About twice the width of the text on a computer, for sharp screens */
    private const MAX_WIDTH = 1600;

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public static function contains(?string $html): bool
    {
        return stripos((string) $html, 'data:image/') !== false;
    }

    /** The text with its pasted pictures saved as files; one that is not a valid picture stays as it is */
    public static function extract(string $html): string
    {
        if (! self::contains($html)) {
            return $html;
        }

        // (no regular expression: one picture can be longer than PCRE's limits)
        $result = '';
        $offset = 0;
        while (($start = stripos($html, 'data:image/', $offset)) !== false) {
            $quote = $start > 0 ? $html[$start - 1] : '';
            $end = in_array($quote, ['"', "'"], true) ? strpos($html, $quote, $start) : false;
            if ($end === false || ! preg_match('/\ssrc\s*=\s*$/i', substr($html, max(0, $start - 12), min(11, $start - 1)))) {
                $result .= substr($html, $offset, $start + 11 - $offset);
                $offset = $start + 11;

                continue;
            }

            $uri = substr($html, $start, $end - $start);
            $result .= substr($html, $offset, $start - $offset).(self::store($uri) ?? $uri);
            $offset = $end;
        }

        return $result.substr($html, $offset);
    }

    /**
     * Pictures after the first load when the reader gets near them ($first: the text is at the top of
     * the page). Not for a text that still holds its pictures: they are already part of the page.
     */
    public static function lazy(string $html, bool $first = true): string
    {
        if (self::contains($html)) {
            return $html;
        }

        return preg_replace_callback('/<img\b(?![^>]*\bloading=)/i', function (array $tag) use (&$first): string {
            $now = $first;
            $first = false;

            return $now ? $tag[0] : $tag[0].' loading="lazy" decoding="async"';
        }, $html) ?? $html;
    }

    /** Saves the picture and returns its address, or null when it is not one we accept */
    private static function store(string $uri): ?string
    {
        $comma = strpos($uri, ',');
        if ($comma === false || ! str_ends_with(strtolower(rtrim(substr($uri, 0, $comma))), ';base64')) {
            return null;
        }

        $bytes = base64_decode(preg_replace('/\s+/', '', substr($uri, $comma + 1)) ?? '', true);
        $info = $bytes ? @getimagesizefromstring($bytes) : false;
        $extension = $info ? (self::EXTENSIONS[$info['mime']] ?? null) : null;
        if ($extension === null) {
            return null;
        }

        // (named by its content: the same picture is saved once)
        $name = CommunityPostFileUploader::BASE_PATH.'/inline/'.sha1($bytes);
        foreach (array_unique([$name.'.webp', $name.'.'.$extension]) as $path) {
            if (is_file(public_path($path))) {
                return CommunityPostFileUploader::url($path);
            }
        }

        $original = public_path($name.'.'.$extension);
        File::ensureDirectoryExists(dirname($original));
        if (File::put($original, $bytes) !== strlen($bytes)) {
            File::delete($original);

            return null;
        }

        // (a GIF may move, and a WebP that is already small enough stays as it is)
        if (in_array($extension, ['jpg', 'png'], true) && ImageThumbnail::shrink($original, public_path($name.'.webp'), self::MAX_WIDTH)) {
            File::delete($original);

            return CommunityPostFileUploader::url($name.'.webp');
        }

        return CommunityPostFileUploader::url($name.'.'.$extension);
    }
}
