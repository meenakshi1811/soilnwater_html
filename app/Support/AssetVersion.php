<?php

namespace App\Support;

/**
 * Cache-busting URLs for files in public/: the version is the file's modification
 * time, so browsers keep a file cached until it actually changes on deploy.
 */
final class AssetVersion
{
    /** @var array<string, string> */
    private static array $versions = [];

    /**
     * asset() URL with a "?v=" version, e.g. AssetVersion::url('assets/css/styles.css').
     */
    public static function url(string $path): string
    {
        return asset($path).'?v='.self::version($path);
    }

    public static function version(string $path): string
    {
        return self::$versions[$path] ??= (string) (@filemtime(public_path(ltrim($path, '/'))) ?: '1');
    }
}
