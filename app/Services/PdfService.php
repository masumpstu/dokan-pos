<?php

namespace App\Services;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * PDF with correct Bangla shaping (juktakkhor). DomPDF can't shape Bengali conjuncts, so Bangla PDFs use mPDF's
 * OpenType layout engine with the bundled Tiro Bangla / Hind Siliguri fonts.
 */
class PdfService
{
    public function make(string $html, string $format = 'A4', string $orientation = 'P'): Mpdf
    {
        $dirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fonts = (new FontVariables)->getDefaults()['fontdata'];
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }
        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => $format, 'orientation' => $orientation, 'tempDir' => $tmp,
            'fontDir' => array_merge($dirs, [resource_path('fonts')]),
            'fontdata' => $fonts + [
                'tirobangla' => ['R' => 'TiroBangla-Regular.ttf', 'useOTL' => 0xFF],
                'hindsiliguri' => ['R' => 'HindSiliguri-Regular.ttf', 'B' => 'HindSiliguri-Bold.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => 'hindsiliguri', 'margin_left' => 10, 'margin_right' => 10, 'margin_top' => 10, 'margin_bottom' => 12,
            'autoScriptToLang' => true, 'autoLangToFont' => false,
        ]);
        $mpdf->WriteHTML($html);

        return $mpdf;
    }

    public function download(string $view, array $data, string $filename, string $format = 'A4', string $orientation = 'P')
    {
        $pdf = $this->make(view($view, $data)->render(), $format, $orientation);

        return response($pdf->Output($filename, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
