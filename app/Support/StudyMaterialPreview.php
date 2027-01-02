<?php

namespace App\Support;

use App\Models\StudyMaterial;
use App\Support\Watermark\PreviewPdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

/**
 * What visitors see of a paid study material before they buy it, as much as its teacher chose: the
 * first pages of a PDF, the top of a picture, the beginning of a written note (cut when shown, see
 * StudyMaterial::previewHtml), or a sample file the teacher uploaded (for Word, PowerPoint, Excel
 * and videos, which can't be cut). The preview is a file of its own, so the locked part never
 * reaches the browser.
 */
final class StudyMaterialPreview
{
    public const DEFAULT_PAGES = 2;

    public const MAX_PAGES = 50;

    public const DEFAULT_PERCENT = 20;

    public const PERCENTS = [10, 20, 30, 40, 50];

    private const DIR = 'uploads/educators/material-previews';

    /** Makes the preview again after the material was saved, or removes it when it is free. */
    public static function sync(StudyMaterial $material, ?UploadedFile $sample = null, bool $removeSample = false): void
    {
        $old = $material->preview_file_path;

        if (! $material->isPaidMaterial()) {
            $material->forceFill([
                'preview_pages' => null,
                'preview_percent' => null,
                'preview_file_path' => null,
                'preview_is_sample' => false,
                'preview_total_pages' => null,
            ]);
        } elseif ($sample) {
            $material->preview_file_path = EducatorFileUploader::storeStudyMaterial($sample, 'material-previews');
            $material->preview_is_sample = true;
            $material->preview_total_pages = null;
        } elseif (! $material->preview_is_sample || $removeSample) {
            $material->preview_is_sample = false;
            $material->preview_total_pages = null;
            $material->preview_file_path = self::make($material);
        }

        if ($material->isDirty()) {
            $material->saveQuietly();
        }
        if ($old && $old !== $material->preview_file_path) {
            EducatorFileUploader::deleteIfExists($old);
        }
    }

    /** The preview made from the material's own file (path under public/), or null when it can't be */
    private static function make(StudyMaterial $material): ?string
    {
        $source = filled($material->file_path) ? public_path($material->file_path) : null;
        if ($material->hasCustomWrittenContent() || ! $source || ! is_file($source)) {
            return null;
        }

        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        $isPdf = $extension === 'pdf';
        if (! $isPdf && ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $directory = public_path(self::DIR);
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
        $path = self::DIR.'/'.Str::uuid().'.'.($isPdf ? 'pdf' : 'jpg');

        // (with the watermark, also for files uploaded before it came in)
        $prepared = StudyMaterialDownloadWatermark::prepare($source);

        try {
            if (! $isPdf) {
                return self::cropImage($prepared['path'], public_path($path), (int) ($material->preview_percent ?: self::DEFAULT_PERCENT)) ? $path : null;
            }

            $made = PreviewPdf::extract($prepared['path'], public_path($path), (int) ($material->preview_pages ?: self::DEFAULT_PAGES));
            $material->preview_total_pages = $made['total'] ?? null;

            return ($made['pages'] ?? 0) > 0 ? $path : null;
        } catch (Throwable $exception) {
            report($exception);
            @unlink(public_path($path));

            return null;
        } finally {
            if ($prepared['temporary']) {
                @unlink($prepared['path']);
            }
        }
    }

    /** The top $percent of the picture */
    private static function cropImage(string $source, string $target, int $percent): bool
    {
        $contents = @file_get_contents($source);
        $image = $contents !== false ? @imagecreatefromstring($contents) : false;
        if (! $image) {
            return false;
        }

        $width = imagesx($image);
        $height = max(1, (int) round(imagesy($image) * $percent / 100));
        $top = imagecreatetruecolor($width, $height);
        imagefill($top, 0, 0, imagecolorallocate($top, 255, 255, 255));
        imagecopy($top, $image, 0, 0, 0, 0, $width, $height);

        return imagejpeg($top, $target, 85);
    }
}
