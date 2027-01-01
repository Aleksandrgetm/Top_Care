<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/** The visitor's calculator selection as a downloadable PDF. */
class CalculatorPdf
{
    public static function render(array $estimate, array $settings, bool $withVat): string
    {
        // vendor/ may be read-only for the web server, so cache font metrics in storage.
        $cache = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($cache);

        $options = new Options;
        $options->setFontCache($cache);
        $options->setDefaultFont('DejaVu Sans'); // has the Latvian letters
        $options->setIsRemoteEnabled(false);

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(self::html($estimate, $settings, $withVat), 'UTF-8');
        $pdf->render();
        $pdf->getCanvas()->page_text(500, 812, '{PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.38, 0.44, 0.42]);

        return (string) $pdf->output();
    }

    public static function html(array $estimate, array $settings, bool $withVat): string
    {
        return view('pdf.calculator-estimate', [
            'estimate' => $estimate,
            'settings' => $settings,
            'withVat' => $withVat,
            'logo' => 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('images/logo.png'))),
        ])->render();
    }
}
