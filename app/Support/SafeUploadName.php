<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Builds names for uploaded files that are stored under public/.
 *
 * The client-supplied extension is only kept when it is a known, non-executable
 * media/document type. Anything else (php, phtml, phar, html, svg, js, ...) is
 * replaced by the extension of the detected content type, or by a harmless
 * fallback, so an upload can never be stored as a script the web server runs or
 * a page the browser renders in the site origin.
 */
final class SafeUploadName
{
    public const IMAGE = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif', 'heic', 'heif'];

    public const VIDEO = ['mp4', 'm4v', 'webm', 'mov', 'avi', 'mkv', 'ogv', '3gp', 'mpeg', 'mpg'];

    public const AUDIO = ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'weba', 'flac', 'amr'];

    public const DOCUMENT = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pps', 'ppsx', 'odt', 'ods', 'odp', 'odg', 'rtf', 'txt', 'csv', 'epub', 'zip', 'rar', '7z'];

    /**
     * Safe, lower-case extension (without the dot) for the uploaded file.
     *
     * @param  list<string>|null  $allowed  restrict to these extensions (defaults to every safe type)
     */
    public static function extension(UploadedFile $file, ?array $allowed = null, string $fallback = 'bin'): string
    {
        $allowed = array_map('strtolower', $allowed ?? self::all());

        $client = strtolower((string) $file->getClientOriginalExtension());
        if ($client !== '' && in_array($client, $allowed, true)) {
            return $client;
        }

        $guessed = strtolower((string) $file->guessExtension());
        if ($guessed !== '' && in_array($guessed, $allowed, true)) {
            return $guessed;
        }

        $fallback = strtolower($fallback);

        return in_array($fallback, $allowed, true) || $fallback === 'bin' ? $fallback : 'bin';
    }

    /**
     * A random file name with a safe extension, e.g. "<uuid>.jpg" or "hero-<uuid>.png".
     *
     * @param  list<string>|null  $allowed
     */
    public static function random(UploadedFile $file, string $prefix = '', ?array $allowed = null, string $fallback = 'bin'): string
    {
        return $prefix.Str::uuid()->toString().'.'.self::extension($file, $allowed, $fallback);
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_values(array_unique([...self::IMAGE, ...self::VIDEO, ...self::AUDIO, ...self::DOCUMENT]));
    }

    /**
     * @return list<string>
     */
    public static function images(): array
    {
        return self::IMAGE;
    }

    /**
     * @return list<string>
     */
    public static function videos(): array
    {
        return self::VIDEO;
    }
}
