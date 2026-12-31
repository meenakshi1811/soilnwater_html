<?php

namespace App\Support;

/**
 * The file to send for a study material download. Files uploaded since the watermark came in
 * are watermarked already (StudyMaterialWatermark::protect) and go out as they are; older ones
 * get a watermarked copy made for the download, until `php artisan study-materials:watermark`
 * has been run.
 */
class StudyMaterialDownloadWatermark
{
    public static function watermarkText(): string
    {
        return StudyMaterialWatermark::text();
    }

    /**
     * @return array{path: string, temporary: bool}
     */
    public static function prepare(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            throw new \InvalidArgumentException('Study material file not found.');
        }

        $publicRoot = rtrim(str_replace('\\', '/', public_path()), '/').'/';
        $normalised = str_replace('\\', '/', $absolutePath);
        if (str_starts_with($normalised, $publicRoot)
            && StudyMaterialWatermark::isProtected(substr($normalised, strlen($publicRoot)))) {
            return ['path' => $absolutePath, 'temporary' => false];
        }

        $copy = StudyMaterialWatermark::watermarkedCopy($absolutePath);

        return $copy !== null
            ? ['path' => $copy, 'temporary' => true]
            : ['path' => $absolutePath, 'temporary' => false];
    }
}
