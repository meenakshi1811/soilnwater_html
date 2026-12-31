<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class EducatorFileUploader
{
    public static function storeImage(UploadedFile $file, string $folder = 'photos'): string
    {
        $directory = public_path('uploads/educators/'.$folder);
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $filename = SafeUploadName::random($file);
        $file->move($directory, $filename);

        return 'uploads/educators/'.$folder.'/'.$filename;
    }

    public static function storeDocument(UploadedFile $file, string $folder = 'materials'): string
    {
        $directory = public_path('uploads/educators/'.$folder);
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $extension = SafeUploadName::extension($file);
        $filename = Str::uuid()->toString().'.'.$extension;

        // Copy binary bytes as-is (no encoding conversion).
        File::put($directory.DIRECTORY_SEPARATOR.$filename, file_get_contents($file->getRealPath()));

        return 'uploads/educators/'.$folder.'/'.$filename;
    }

    /**
     * A study material file (notes, papers, solutions...): stored like any document, then given
     * the SoilnWater watermark on every page, with the original kept privately
     * (see StudyMaterialWatermark).
     */
    public static function storeStudyMaterial(UploadedFile $file, string $folder = 'materials'): string
    {
        $path = self::storeDocument($file, $folder);
        StudyMaterialWatermark::protect($path);

        return $path;
    }

    public static function deleteIfExists(?string $path): void
    {
        if (! $path) {
            return;
        }

        StudyMaterialWatermark::forget($path);

        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
