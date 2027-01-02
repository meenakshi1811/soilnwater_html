<?php

namespace App\Support;

use App\Support\Watermark\PdfClassicRewriter;
use App\Support\Watermark\WatermarkPdf;
use setasign\Fpdi\PdfParser\PdfParserException;
use Throwable;
use ZipArchive;

/**
 * The SoilnWater watermark on study material files: "SoilnWater" repeated across every page,
 * slanted and see-through, behind or over the content.
 *
 * protect() is run on each upload. It keeps the teacher's original under storage/ (not public)
 * and puts the watermarked copy in its place under public/, so the page preview, the file's own
 * address and every download show the watermark. A file with a kept original is watermarked.
 *
 * PDF, JPG/PNG/WebP/GIF, Word (.docx) and PowerPoint (.pptx) can be watermarked. Other types
 * (old .doc/.ppt, Excel, text, zip, video) are left as they are.
 */
final class StudyMaterialWatermark
{
    private const ORIGINALS_DIR = 'app/private/study-material-originals';

    /** Navy (#16324F), the site's dark blue */
    private const COLOUR = [22, 50, 79];

    /** How strongly the watermark shows (0 to 1) */
    private const OPACITY = 0.13;

    /** Degrees, anticlockwise */
    private const ANGLE = 35;

    /** Gap between one "SoilnWater" and the next, as a multiple of the word's width */
    private const STEP_ACROSS = 3.15;

    private const STEP_DOWN = 1.43;

    /** Why the last file could not be watermarked (for the artisan command) */
    private static ?string $lastError = null;

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    public static function text(): string
    {
        $text = trim((string) config('app.study_material_watermark', 'SoilnWater'));

        return $text !== '' ? $text : 'SoilnWater';
    }

    /**
     * Watermarks a file stored under public/ in place, keeping the original privately.
     * True when the file is watermarked (now or before).
     */
    public static function protect(?string $relativePath): bool
    {
        $relativePath = self::normalise($relativePath);
        if ($relativePath === null || ! is_file(public_path($relativePath))) {
            return false;
        }
        if (self::isProtected($relativePath)) {
            return true;
        }

        $publicPath = public_path($relativePath);
        $copy = self::watermarkedCopy($publicPath);
        if ($copy === null) {
            return false;
        }

        try {
            $original = self::originalPath($relativePath);
            if (! is_dir(dirname($original)) && ! @mkdir(dirname($original), 0755, true) && ! is_dir(dirname($original))) {
                return false;
            }

            if (! @copy($publicPath, $original)) {
                return false;
            }
            if (! @copy($copy, $publicPath)) {
                @unlink($original);

                return false;
            }

            return true;
        } finally {
            @unlink($copy);
        }
    }

    /**
     * Watermarks the file again from its kept original (after the look of the watermark changed).
     * True when the file now carries the current watermark.
     */
    public static function refresh(?string $relativePath): bool
    {
        $relativePath = self::normalise($relativePath);
        if ($relativePath === null || ! self::isProtected($relativePath)) {
            return self::protect($relativePath);
        }

        $copy = self::watermarkedCopy(self::originalPath($relativePath));
        if ($copy === null) {
            return false;
        }

        try {
            return @copy($copy, public_path($relativePath));
        } finally {
            @unlink($copy);
        }
    }

    public static function isProtected(?string $relativePath): bool
    {
        $relativePath = self::normalise($relativePath);

        return $relativePath !== null && is_file(self::originalPath($relativePath));
    }

    /** Removes the kept original of a file that is being deleted. */
    public static function forget(?string $relativePath): void
    {
        $relativePath = self::normalise($relativePath);
        if ($relativePath !== null) {
            @unlink(self::originalPath($relativePath));
        }
    }

    /** The file was moved (see StudyMaterialPaidFiles): its kept original follows it. */
    public static function moveOriginal(string $from, string $to): void
    {
        $from = self::normalise($from);
        $to = self::normalise($to);
        if ($from === null || $to === null || ! is_file(self::originalPath($from))) {
            return;
        }

        $target = self::originalPath($to);
        if (! is_dir(dirname($target))) {
            @mkdir(dirname($target), 0755, true);
        }
        @rename(self::originalPath($from), $target);
    }

    public static function supports(string $path): bool
    {
        return self::kind($path) !== null;
    }

    /**
     * A watermarked copy of the file in the temp folder (the caller deletes it), or null when this
     * kind of file can't be watermarked or the file can't be read.
     */
    public static function watermarkedCopy(string $absolutePath): ?string
    {
        self::$lastError = null;
        if (! is_file($absolutePath)) {
            self::$lastError = 'File not found.';

            return null;
        }

        @set_time_limit(300);
        self::raiseMemoryLimit();

        try {
            return match (self::kind($absolutePath)) {
                'pdf' => self::pdf($absolutePath),
                'image' => self::image($absolutePath),
                'docx' => self::docx($absolutePath),
                'pptx' => self::pptx($absolutePath),
                default => null,
            };
        } catch (Throwable $exception) {
            self::$lastError = get_class($exception).': '.$exception->getMessage();
            report($exception);

            return null;
        }
    }

    /** A long PDF is rebuilt in memory: at least 512 MB while it is watermarked */
    private static function raiseMemoryLimit(): void
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '' || $limit === '-1') {
            return;
        }

        $bytes = (int) $limit * match (strtolower(substr($limit, -1))) {
            'g' => 1 << 30,
            'm' => 1 << 20,
            'k' => 1 << 10,
            default => 1,
        };
        if ($bytes < 512 << 20) {
            @ini_set('memory_limit', '512M');
        }
    }

    private static function kind(string $path): ?string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match (true) {
            $extension === 'pdf' => 'pdf',
            in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) => 'image',
            $extension === 'docx' => 'docx',
            $extension === 'pptx' => 'pptx',
            default => null,
        };
    }

    private static function normalise(?string $relativePath): ?string
    {
        $relativePath = trim(str_replace('\\', '/', (string) $relativePath), '/');

        return $relativePath === '' || str_contains($relativePath, '..') ? null : $relativePath;
    }

    private static function originalPath(string $relativePath): string
    {
        return storage_path(self::ORIGINALS_DIR.'/'.$relativePath);
    }

    private static function tempPath(string $extension): ?string
    {
        $base = tempnam(sys_get_temp_dir(), 'snw_wm_');
        if ($base === false) {
            return null;
        }
        @unlink($base);

        return $base.'.'.$extension;
    }

    private static function fontPath(): ?string
    {
        $path = resource_path('fonts/DejaVuSans-Bold.ttf');

        return is_file($path) ? $path : null;
    }

    // ---- PDF ----------------------------------------------------------------------------------

    private static function pdf(string $source): ?string
    {
        $rewritten = null;

        try {
            $pdf = new WatermarkPdf;
            try {
                $pageCount = $pdf->setSourceFile($source);
            } catch (PdfParserException) {
                // (a compressed PDF 1.5+ file: store it the old way, which FPDI can read)
                $rewritten = self::tempPath('pdf');
                if ($rewritten === null || ! PdfClassicRewriter::rewrite($source, $rewritten)) {
                    self::$lastError = 'Could not read this PDF: '.(PdfClassicRewriter::$lastError ?? 'no temp file');

                    return null;
                }
                $pdf = new WatermarkPdf;
                $pageCount = $pdf->setSourceFile($rewritten);
            }

            $pdf->SetAutoPageBreak(false);
            $pdf->SetTitle(pathinfo($source, PATHINFO_FILENAME));
            $pdf->SetCreator('SoilnWater');
            $text = self::text();

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $template = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
                self::drawPdfWatermark($pdf, $text, (float) $size['width'], (float) $size['height']);
            }

            $target = self::tempPath('pdf');
            if ($target === null) {
                return null;
            }
            $pdf->Output('F', $target);

            return is_file($target) ? $target : null;
        } finally {
            if ($rewritten !== null) {
                @unlink($rewritten);
            }
        }
    }

    /** "SoilnWater" in rows across the page (sizes in mm) */
    private static function drawPdfWatermark(WatermarkPdf $pdf, string $text, float $width, float $height): void
    {
        // (18pt on A4, larger on large pages)
        $fontSize = max(10.0, min(50.0, 18.0 * min($width, $height) / 210.0));

        $pdf->saveState();
        $pdf->SetFont('Helvetica', 'B', $fontSize);
        $pdf->SetTextColor(...self::COLOUR);
        $pdf->setOpacity(self::OPACITY, 'Multiply');

        $textWidth = $pdf->GetStringWidth($text);
        $stepX = $textWidth * self::STEP_ACROSS;
        $stepY = $textWidth * self::STEP_DOWN;
        $row = 0;

        for ($y = $stepY * 0.55; $y < $height + $textWidth; $y += $stepY, $row++) {
            $shift = $row % 2 === 0 ? 0.0 : $stepX / 2;
            for ($x = -$textWidth + $shift; $x < $width; $x += $stepX) {
                $pdf->rotatedText($x, $y, $text, self::ANGLE);
            }
        }

        $pdf->restoreState();
    }

    // ---- images -------------------------------------------------------------------------------

    private static function image(string $source): ?string
    {
        $info = @getimagesize($source);
        if (! is_array($info) || empty($info[2])) {
            return null;
        }

        $type = $info[2];
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($source),
            default => false,
        };
        if (! $image) {
            return null;
        }

        if ($type === IMAGETYPE_GIF || ! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, true);
        imagesavealpha($image, true);

        self::drawImageWatermark($image);

        $extension = match ($type) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF => 'gif',
            default => 'png',
        };
        $target = self::tempPath($extension);

        $saved = $target !== null && match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $target, 90),
            IMAGETYPE_WEBP => imagewebp($image, $target, 90),
            IMAGETYPE_GIF => imagegif($image, $target),
            default => imagepng($image, $target),
        };

        return $saved ? $target : null;
    }

    private static function drawImageWatermark(\GdImage $image): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $text = self::text();
        // (GD alpha: 0 = solid, 127 = clear)
        $colour = imagecolorallocatealpha($image, ...[...self::COLOUR, (int) round(127 * (1 - self::OPACITY * 1.25))]);
        $font = self::fontPath();

        if ($font === null || ! function_exists('imagettftext')) {
            $stepX = max(imagefontwidth(5) * strlen($text) + 60, (int) round($width * 0.33));
            $stepY = max(imagefontheight(5) + 40, (int) round($height * 0.25));
            for ($y = 0, $row = 0; $y < $height; $y += $stepY, $row++) {
                for ($x = $row % 2 ? -$stepX / 2 : 0; $x < $width; $x += $stepX) {
                    imagestring($image, 5, (int) $x, $y, $text, $colour);
                }
            }

            return;
        }

        // (as large on the picture as on an A4 page)
        $fontSize = max(9.0, min($width, $height) * 0.0315);
        $box = imagettfbbox($fontSize, 0, $font, $text);
        $textWidth = abs($box[2] - $box[0]);
        $stepX = $textWidth * self::STEP_ACROSS;
        $stepY = $textWidth * self::STEP_DOWN;

        for ($y = $stepY * 0.55, $row = 0; $y < $height + $textWidth; $y += $stepY, $row++) {
            $shift = $row % 2 === 0 ? 0.0 : $stepX / 2;
            for ($x = -$textWidth + $shift; $x < $width; $x += $stepX) {
                imagettftext($image, $fontSize, self::ANGLE, (int) round($x), (int) round($y), $colour, $font, $text);
            }
        }
    }

    // ---- Word (.docx) -------------------------------------------------------------------------

    private const DOCX_HEADER_PART = 'word/header-snw-watermark.xml';

    private const DOCX_HEADER_REL = 'rIdSnwWatermark';

    private const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const NS_V = 'urn:schemas-microsoft-com:vml';

    private const NS_O = 'urn:schemas-microsoft-com:office:office';

    /**
     * Word shows a watermark from the page header: the same shapes Word's own Design > Watermark
     * makes, tiled. They go into every header the document has, and the first section gets one
     * of its own for the pages that have none.
     */
    private static function docx(string $source): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $target = self::tempPath('docx');
        if ($target === null || ! @copy($source, $target)) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($target) !== true) {
            @unlink($target);

            return null;
        }

        $done = false;

        try {
            $document = $zip->getFromName('word/document.xml');
            $relations = $zip->getFromName('word/_rels/document.xml.rels');
            $types = $zip->getFromName('[Content_Types].xml');
            if ($document === false || $relations === false || $types === false
                || ! str_contains($document, '<w:body') || str_contains($relations, self::DOCX_HEADER_REL)) {
                return null;
            }

            [$pageWidth, $pageHeight] = self::docxPageSize($document);
            // (shape ids are unique across the document: a block of 500 per header)
            $nextShapeId = 3000;

            // 1. Every header the document already has
            $headerTargets = [];
            if (preg_match_all('/<Relationship\b[^>]*>/', $relations, $tags)) {
                foreach ($tags[0] as $tag) {
                    if (str_contains($tag, '/relationships/header"') && preg_match('/\bTarget="([^"]+)"/', $tag, $targetMatch)) {
                        $headerTargets[] = self::docxPartName($targetMatch[1]);
                    }
                }
            }

            foreach (array_unique($headerTargets) as $part) {
                $header = $zip->getFromName($part);
                if ($header === false) {
                    continue;
                }
                $header = self::docxAddNamespaces($header, '<w:hdr', ['v' => self::NS_V, 'o' => self::NS_O]);
                $watermark = self::docxWatermark($pageWidth, $pageHeight, $nextShapeId += 500);
                // (a header with Word's own watermark already has the shape type)
                $run = self::docxRun(str_contains($header, 'id="_x0000_t136"') ? '' : $watermark['shapetype'], $watermark['shapes']);
                $position = strpos($header, '</w:p>');
                if ($position !== false) {
                    $header = substr_replace($header, $run, $position, 0);
                } else {
                    $header = (string) preg_replace_callback('/<w:hdr\b[^>]*>/', fn ($m) => $m[0].self::docxParagraph($run), $header, 1);
                }
                $zip->addFromString($part, $header);
            }

            // 2. A header of our own for the first section's pages that have none (later sections
            //    without headers take the first one's)
            if (! preg_match('/<w:sectPr\b[^>]*?(\/?)>/', $document, $sectionTag, PREG_OFFSET_CAPTURE)) {
                return null;
            }
            $tagText = $sectionTag[0][0];
            $tagOffset = $sectionTag[0][1];
            $selfClosing = $sectionTag[1][0] === '/';

            $section = $selfClosing ? '' : substr($document, $tagOffset, (int) strpos($document, '</w:sectPr>', $tagOffset) - $tagOffset);
            $missing = [];
            foreach (['default', 'first', 'even'] as $kind) {
                if (! preg_match('/<w:headerReference\b[^>]*w:type="'.$kind.'"/', $section)) {
                    $missing[] = '<w:headerReference w:type="'.$kind.'" r:id="'.self::DOCX_HEADER_REL.'"/>';
                }
            }

            if ($missing !== []) {
                $references = implode('', $missing);
                $replacement = $selfClosing
                    ? substr($tagText, 0, -2).'>'.$references.'</w:sectPr>'
                    : $tagText.$references;
                $document = substr_replace($document, $replacement, $tagOffset, strlen($tagText));
                $document = self::docxAddNamespaces($document, '<w:document', ['r' => self::NS_R]);

                $zip->addFromString(self::DOCX_HEADER_PART,
                    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
                    .'<w:hdr xmlns:w="'.self::NS_W.'" xmlns:r="'.self::NS_R.'" xmlns:v="'.self::NS_V.'" xmlns:o="'.self::NS_O.'">'
                    .self::docxParagraph(self::docxRun(...array_values(self::docxWatermark($pageWidth, $pageHeight, $nextShapeId + 500)))).'</w:hdr>');
                $zip->addFromString('word/document.xml', $document);
                $zip->addFromString('word/_rels/document.xml.rels', str_replace('</Relationships>',
                    '<Relationship Id="'.self::DOCX_HEADER_REL.'" Type="'.self::NS_R.'/header" Target="'.basename(self::DOCX_HEADER_PART).'"/></Relationships>',
                    $relations));
                $zip->addFromString('[Content_Types].xml', str_replace('</Types>',
                    '<Override PartName="/'.self::DOCX_HEADER_PART.'" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/></Types>',
                    $types));
            } elseif ($headerTargets === []) {
                return null;
            }

            $done = true;
        } finally {
            $zip->close();
            if (! $done) {
                @unlink($target);
            }
        }

        return $target;
    }

    /** "header1.xml" or "/word/header1.xml" as the zip's part name */
    private static function docxPartName(string $target): string
    {
        return str_starts_with($target, '/') ? ltrim($target, '/') : 'word/'.$target;
    }

    /**
     * Page size of the first section, in points.
     *
     * @return array{0: float, 1: float}
     */
    private static function docxPageSize(string $document): array
    {
        $width = 595.0;
        $height = 842.0;
        if (preg_match('/<w:pgSz\b[^>]*>/', $document, $tag)) {
            if (preg_match('/w:w="(\d+)"/', $tag[0], $w)) {
                $width = (int) $w[1] / 20;
            }
            if (preg_match('/w:h="(\d+)"/', $tag[0], $h)) {
                $height = (int) $h[1] / 20;
            }
        }

        return [$width, $height];
    }

    /**
     * Declares the namespaces on the root element where they are missing.
     *
     * @param  array<string, string>  $namespaces  prefix => URI
     */
    private static function docxAddNamespaces(string $xml, string $rootStart, array $namespaces): string
    {
        return (string) preg_replace_callback('/'.preg_quote($rootStart, '/').'\b[^>]*>/', function ($match) use ($namespaces) {
            $tag = $match[0];
            foreach ($namespaces as $prefix => $uri) {
                if (! str_contains($tag, 'xmlns:'.$prefix.'=')) {
                    $tag = substr($tag, 0, -1).' xmlns:'.$prefix.'="'.$uri.'">';
                }
            }

            return $tag;
        }, $xml, 1);
    }

    private static function docxRun(string $shapetype, string $shapes): string
    {
        return '<w:r><w:rPr><w:noProof/></w:rPr><w:pict>'.$shapetype.$shapes.'</w:pict></w:r>';
    }

    /** A paragraph one point high, for a header that has none to add the shapes to */
    private static function docxParagraph(string $run): string
    {
        return '<w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr>'.$run.'</w:p>';
    }

    /**
     * The tiled watermark: the shape type Word's own watermark uses (WordArt text along a path)
     * and one shape per "SoilnWater", in points from the page's top left corner.
     *
     * @return array{shapetype: string, shapes: string}
     */
    private static function docxWatermark(float $pageWidth, float $pageHeight, int $firstShapeId): array
    {
        $text = htmlspecialchars(self::text(), ENT_XML1 | ENT_QUOTES);
        $colour = vsprintf('#%02X%02X%02X', self::COLOUR);
        $shapeWidth = 105.0;
        $shapeHeight = 21.0;
        $stepX = $shapeWidth * (self::STEP_ACROSS - 0.15);
        $stepY = $shapeWidth * self::STEP_DOWN;

        $shapetype = '<v:shapetype id="_x0000_t136" coordsize="21600,21600" o:spt="136" adj="10800" path="m@7,l@8,m@5,21600l@6,21600e">'
            .'<v:formulas><v:f eqn="sum #0 0 10800"/><v:f eqn="prod #0 2 1"/><v:f eqn="sum 21600 0 @1"/><v:f eqn="sum 0 0 @2"/>'
            .'<v:f eqn="sum 21600 0 @3"/><v:f eqn="if @0 @3 0"/><v:f eqn="if @0 21600 @1"/><v:f eqn="if @0 0 @2"/>'
            .'<v:f eqn="if @0 @4 21600"/><v:f eqn="mid @5 @6"/><v:f eqn="mid @8 @5"/><v:f eqn="mid @7 @8"/>'
            .'<v:f eqn="mid @6 @7"/><v:f eqn="sum @6 0 @5"/></v:formulas>'
            .'<v:path textpathok="t" o:connecttype="custom" o:connectlocs="@9,0;@10,10800;@11,21600;@12,10800" o:connectangles="270,180,90,0"/>'
            .'<v:textpath on="t" fitshape="t"/><v:handles><v:h position="#0,bottomRight" xrange="6629,14971"/></v:handles>'
            .'<o:lock v:ext="edit" text="t" shapetype="t"/></v:shapetype>';

        $shapes = '';
        $count = 0;
        for ($y = -$shapeHeight, $row = 0; $y < $pageHeight; $y += $stepY, $row++) {
            $shift = $row % 2 === 0 ? 0.0 : $stepX / 2;
            for ($x = -$shapeWidth / 2 + $shift; $x < $pageWidth; $x += $stepX) {
                $count++;
                $shapes .= sprintf(
                    '<v:shape id="SnwWatermark%1$d" o:spid="_x0000_s%2$d" type="#_x0000_t136" o:allowincell="f" fillcolor="%3$s" stroked="f" '
                    .'style="position:absolute;margin-left:%4$.1fpt;margin-top:%5$.1fpt;width:%6$.1fpt;height:%7$.1fpt;rotation:%8$d;z-index:-%9$d;'
                    .'mso-position-horizontal:absolute;mso-position-horizontal-relative:page;mso-position-vertical:absolute;mso-position-vertical-relative:page">'
                    .'<v:fill opacity="%10$.2F"/><v:textpath style="font-family:&quot;Arial&quot;;font-size:1pt;font-weight:bold" string="%11$s"/></v:shape>',
                    $firstShapeId + $count, $firstShapeId + $count, $colour, $x, $y, $shapeWidth, $shapeHeight, 360 - self::ANGLE, 251650000 + $count,
                    self::OPACITY, $text
                );
            }
        }

        return ['shapetype' => $shapetype, 'shapes' => $shapes];
    }

    // ---- PowerPoint (.pptx) -------------------------------------------------------------------

    /** "SoilnWater" text boxes over each slide, see-through */
    private static function pptx(string $source): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $target = self::tempPath('pptx');
        if ($target === null || ! @copy($source, $target)) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($target) !== true) {
            @unlink($target);

            return null;
        }

        $changed = 0;

        try {
            $presentation = (string) $zip->getFromName('ppt/presentation.xml');
            $slideWidth = 12192000;
            $slideHeight = 6858000;
            if (preg_match('/<p:sldSz\b[^>]*\bcx="(\d+)"[^>]*\bcy="(\d+)"/', $presentation, $size)) {
                $slideWidth = (int) $size[1];
                $slideHeight = (int) $size[2];
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (! preg_match('#^ppt/slides/slide\d+\.xml$#', $name)) {
                    continue;
                }

                $slide = $zip->getFromName($name);
                if ($slide === false || str_contains($slide, 'SoilnWater watermark') || ! str_contains($slide, '</p:spTree>')) {
                    continue;
                }

                $nextId = 1;
                if (preg_match_all('/<p:cNvPr\b[^>]*\bid="(\d+)"/', $slide, $ids)) {
                    $nextId = max(array_map('intval', $ids[1])) + 1;
                }

                $slide = str_replace('</p:spTree>', self::pptxShapes($slideWidth, $slideHeight, $nextId).'</p:spTree>', $slide);
                if (! str_contains($slide, 'xmlns:a=')) {
                    $slide = preg_replace('/<p:sld\b/', '<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"', $slide, 1);
                }
                $zip->addFromString($name, $slide);
                $changed++;
            }
        } finally {
            $zip->close();
        }

        if ($changed === 0) {
            @unlink($target);

            return null;
        }

        return $target;
    }

    private static function pptxShapes(int $slideWidth, int $slideHeight, int $firstId): string
    {
        $emuPerPoint = 12700;
        $text = htmlspecialchars(self::text(), ENT_XML1 | ENT_QUOTES);
        $colour = vsprintf('%02X%02X%02X', self::COLOUR);
        // (20pt on a 13.33in-wide slide)
        $fontSize = (int) round(2000 * max(0.5, min(2.0, $slideWidth / 12192000)));
        $boxWidth = (int) round(mb_strlen(self::text()) * 0.62 * $fontSize / 100 * $emuPerPoint);
        $boxHeight = (int) round($fontSize / 100 * 1.4 * $emuPerPoint);
        $stepX = (int) round($boxWidth * self::STEP_ACROSS);
        $stepY = (int) round($boxWidth * self::STEP_DOWN);

        $shapes = '';
        $id = $firstId;
        for ($y = (int) round($stepY * 0.2), $row = 0; $y < $slideHeight; $y += $stepY, $row++) {
            $shift = $row % 2 === 0 ? 0 : intdiv($stepX, 2);
            for ($x = -intdiv($boxWidth, 2) + $shift; $x < $slideWidth; $x += $stepX) {
                $shapes .= '<p:sp><p:nvSpPr><p:cNvPr id="'.$id.'" name="SoilnWater watermark '.$id.'"/>'
                    .'<p:cNvSpPr txBox="1"><a:spLocks noGrp="1" noSelect="1" noRot="1" noMove="1" noResize="1" noTextEdit="1"/></p:cNvSpPr><p:nvPr userDrawn="1"/></p:nvSpPr>'
                    .'<p:spPr><a:xfrm rot="'.((360 - self::ANGLE) * 60000).'"><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$boxWidth.'" cy="'.$boxHeight.'"/></a:xfrm>'
                    .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/></p:spPr>'
                    .'<p:txBody><a:bodyPr wrap="none" lIns="0" tIns="0" rIns="0" bIns="0" anchor="ctr"><a:noAutofit/></a:bodyPr><a:lstStyle/>'
                    .'<a:p><a:pPr algn="ctr"/><a:r><a:rPr lang="en-US" sz="'.$fontSize.'" b="1" dirty="0">'
                    .'<a:solidFill><a:srgbClr val="'.$colour.'"><a:alpha val="'.(int) round(self::OPACITY * 100000).'"/></a:srgbClr></a:solidFill>'
                    .'<a:latin typeface="Arial"/></a:rPr><a:t>'.$text.'</a:t></a:r></a:p></p:txBody></p:sp>';
                $id++;
            }
        }

        return $shapes;
    }
}
