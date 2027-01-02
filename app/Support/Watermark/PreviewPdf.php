<?php

namespace App\Support\Watermark;

use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\PdfParser\Type\PdfDictionary;
use setasign\Fpdi\PdfParser\Type\PdfType;

/**
 * The first pages of a PDF as a file of its own: the free preview of a paid study material.
 */
class PreviewPdf extends WatermarkPdf
{
    /**
     * @return array{pages: int, total: int}|null  pages written and pages in the source, or null when
     *                                             the PDF can't be read or has no page to spare
     */
    public static function extract(string $source, string $destination, int $pages): ?array
    {
        $rewritten = null;

        try {
            $pdf = new self;
            try {
                $total = $pdf->setSourceFile($source);
            } catch (PdfParserException) {
                // (a compressed PDF 1.5+ file, see PdfClassicRewriter)
                $rewritten = $destination.'.tmp';
                if (! PdfClassicRewriter::rewrite($source, $rewritten)) {
                    return null;
                }
                $pdf = new self;
                $total = $pdf->setSourceFile($rewritten);
            }

            // At least one page always stays locked
            $pages = min($pages, $total - 1);
            if ($pages < 1) {
                return ['pages' => 0, 'total' => $total];
            }

            $pdf->SetAutoPageBreak(false);
            $pdf->SetCreator('SoilnWater');
            for ($page = 1; $page <= $pages; $page++) {
                $template = $pdf->importPage($page);
                $pdf->dropUnusedObjects($template);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
            }
            $pdf->Output('F', $destination);

            return is_file($destination) ? ['pages' => $pages, 'total' => $total] : null;
        } finally {
            if ($rewritten !== null) {
                @unlink($rewritten);
            }
        }
    }

    /**
     * Many PDFs list the pictures and forms of every page on each page (our watermarked copies do):
     * copied as they are, the locked pages would be inside the preview file. Keeps only what this
     * page draws.
     */
    private function dropUnusedObjects(string $template): void
    {
        $stream = $this->importedPages[$template]['stream'];
        $parser = $this->getPdfReader($this->importedPages[$template]['readerId'])->getParser();

        $resources = PdfType::resolve(PdfDictionary::get($stream->value, 'Resources'), $parser);
        if (! $resources instanceof PdfDictionary) {
            return;
        }
        $objects = PdfType::resolve(PdfDictionary::get($resources, 'XObject'), $parser);
        if (! $objects instanceof PdfDictionary) {
            return;
        }

        preg_match_all('~/([^\s/<>\[\]()%{}]+)\s+Do\b~', $stream->getUnfilteredStream(), $matches);

        $kept = clone $resources;
        $kept->value['XObject'] = PdfDictionary::create(array_intersect_key($objects->value, array_flip($matches[1])));
        $stream->value->value['Resources'] = $kept;
    }
}
