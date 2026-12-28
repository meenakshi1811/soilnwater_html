<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Pictures pasted into the editor (e.g. from Word) arrive inside the text itself, as
 * src="data:image/png;base64,...". A few photos make an article tens of megabytes, which the database,
 * the sanitizer and the visitor then load on every view. This saves each one as a file in
 * uploads/community-posts/inline and puts its address in the text instead.
 */
final class InlineImages
{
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
        $path = CommunityPostFileUploader::BASE_PATH.'/inline/'.sha1($bytes).'.'.$extension;
        $file = public_path($path);
        if (! is_file($file)) {
            File::ensureDirectoryExists(dirname($file));
            if (File::put($file, $bytes) !== strlen($bytes)) {
                File::delete($file);

                return null;
            }
        }

        return CommunityPostFileUploader::url($path);
    }
}
