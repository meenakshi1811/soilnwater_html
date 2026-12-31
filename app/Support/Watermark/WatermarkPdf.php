<?php

namespace App\Support\Watermark;

use setasign\Fpdi\Fpdi;

// FPDI extends the global \FPDF, which the fpdf/fpdf package only provides as Fpdf\Fpdf (Laravel
// adds the alias from package discovery, which a server may not have run)
if (! class_exists('FPDF')) {
    class_alias(\Fpdf\Fpdf::class, 'FPDF');
}

/**
 * FPDI with two things FPDF lacks: see-through drawing (an ExtGState with an opacity) and
 * text at an angle. Used to lay the SoilnWater watermark over every page of a PDF.
 */
class WatermarkPdf extends Fpdi
{
    /** @var array<int, array{params: array<string, string>, n?: int}> */
    protected array $graphicStates = [];

    /**
     * Draws everything after it at this opacity, mixed with the page in this blend mode
     * (Multiply keeps the page's text as dark as it was).
     */
    public function setOpacity(float $opacity, string $blendMode = 'Normal'): void
    {
        $params = [
            'ca' => sprintf('%.3F', $opacity),
            'CA' => sprintf('%.3F', $opacity),
            'BM' => '/'.$blendMode,
        ];

        // (one graphics state per opacity, shared by every page)
        $index = null;
        foreach ($this->graphicStates as $existing => $state) {
            if ($state['params'] === $params) {
                $index = $existing;
                break;
            }
        }
        if ($index === null) {
            $index = count($this->graphicStates) + 1;
            $this->graphicStates[$index] = ['params' => $params];
        }

        $this->_out(sprintf('/GS%d gs', $index));
    }

    /**
     * Writes text turned by $angle degrees (anticlockwise) around its start point, in user units.
     */
    public function rotatedText(float $x, float $y, string $text, float $angle): void
    {
        $radians = deg2rad($angle);
        $cos = cos($radians);
        $sin = sin($radians);
        $cx = $x * $this->k;
        $cy = ($this->h - $y) * $this->k;

        $this->_out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm', $cos, $sin, -$sin, $cos, $cx, $cy, -$cx, -$cy));
        $this->Text($x, $y, $text);
        $this->_out('Q');
    }

    /** Saves the drawing state, so the watermark's opacity and colour don't reach what follows. */
    public function saveState(): void
    {
        $this->_out('q');
    }

    public function restoreState(): void
    {
        $this->_out('Q');
    }

    protected function _putresources()
    {
        foreach ($this->graphicStates as $index => $state) {
            $this->_newobj();
            $this->graphicStates[$index]['n'] = $this->n;
            $this->_put('<</Type /ExtGState');
            foreach ($state['params'] as $key => $value) {
                $this->_put('/'.$key.' '.$value);
            }
            $this->_put('>>');
            $this->_put('endobj');
        }

        parent::_putresources();
    }

    protected function _putresourcedict()
    {
        parent::_putresourcedict();

        if ($this->graphicStates !== []) {
            $this->_put('/ExtGState <<');
            foreach ($this->graphicStates as $index => $state) {
                $this->_put('/GS'.$index.' '.$state['n'].' 0 R');
            }
            $this->_put('>>');
        }
    }

    protected function _enddoc()
    {
        if ($this->graphicStates !== [] && $this->PDFVersion < '1.4') {
            $this->PDFVersion = '1.4';
        }

        parent::_enddoc();
    }
}
