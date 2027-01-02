<?php

namespace App\Support;

use App\Models\StudyMaterial;

/**
 * Where a study material's files are kept: a paid one's under uploads/educators/paid-materials, which
 * the web server refuses to serve (public/.htaccess), so they only open through the site for people
 * who bought it (StudyMaterialLibraryController::file and the downloads). A free one's stay where
 * they are uploaded.
 */
final class StudyMaterialPaidFiles
{
    private const PAID_DIR = 'uploads/educators/paid-materials/';

    /** Folders of free files, by the field that holds the path */
    private const FREE_DIRS = [
        'file_path' => 'uploads/educators/materials/',
        'solution_file_path' => 'uploads/educators/material-solutions/',
        'solved_worksheet_file_path' => 'uploads/educators/material-solutions/',
    ];

    /** Moves the files to the folder that fits the material's price now. */
    public static function sync(StudyMaterial $material): void
    {
        $paid = $material->isPaidMaterial();
        $meta = is_array($material->meta) ? $material->meta : [];

        foreach (self::FREE_DIRS as $field => $freeDir) {
            $path = $field === 'file_path' ? $material->file_path : ($meta[$field] ?? null);
            if (! is_string($path) || $path === '' || $paid === str_starts_with($path, self::PAID_DIR)) {
                continue;
            }

            $target = ($paid ? self::PAID_DIR : $freeDir).basename($path);
            if (! self::move($path, $target)) {
                continue;
            }

            if ($field === 'file_path') {
                $material->file_path = $target;
            } else {
                $meta[$field] = $target;
                $material->meta = $meta;
            }
        }

        if ($material->isDirty()) {
            $material->saveQuietly();
        }
    }

    private static function move(string $from, string $to): bool
    {
        $source = public_path($from);
        $target = public_path($to);
        if (! is_file($source)) {
            return false;
        }
        if (! is_dir(dirname($target)) && ! @mkdir(dirname($target), 0755, true) && ! is_dir(dirname($target))) {
            return false;
        }
        if (! @rename($source, $target)) {
            return false;
        }

        StudyMaterialWatermark::moveOriginal($from, $to);

        return true;
    }
}
