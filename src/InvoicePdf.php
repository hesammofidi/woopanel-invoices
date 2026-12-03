<?php

declare(strict_types=1);

namespace WooPanelInvoices;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use WooPanelInvoices\PdfVendor\Mpdf\HTMLParserMode;
use WooPanelInvoices\PdfVendor\Mpdf\Mpdf;
use WooPanelInvoices\PdfVendor\Mpdf\Output\Destination;

final class InvoicePdf
{
    public static function render(string $root, View $view, array $data): string
    {
        $temp = rtrim(sys_get_temp_dir(), '/\\') . '/woopanel-invoice-' . bin2hex(random_bytes(12));
        if (!mkdir($temp, 0700)) {
            throw new \RuntimeException('مسیر موقت تولید PDF در دسترس نیست.');
        }
        try {
            $pdf = new Mpdf([
                'format' => 'A6-L',
                'margin_left' => 6, 'margin_right' => 6, 'margin_top' => 5, 'margin_bottom' => 5,
                'tempDir' => $temp,
                'fontDir' => [$root . '/assets/fonts', $root . '/pdf-vendor/mpdf/mpdf/ttfonts'],
                'fontdata' => [
                    'vazir' => ['R' => 'Vazirmatn-Regular.ttf', 'B' => 'Vazirmatn-Bold.ttf', 'useOTL' => 0xFF],
                    'dejavusans' => ['R' => 'DejaVuSans.ttf', 'useOTL' => 0xFF],
                ],
                'backupSubsFont' => ['dejavusans'],
                'backupSIPFont' => 'dejavusans',
                'default_font' => 'vazir',
            ]);
            $pdf->SetDirectionality('rtl');
            $pdf->WriteHTML(file_get_contents($root . '/views/invoice-pdf.css'), HTMLParserMode::HEADER_CSS);
            foreach (array_values($data['orders']) as $index => $order) {
                if ($index > 0) {
                    $pdf->AddPage();
                }
                $pdf->WriteHTML($view->render('invoice-label', [...$data, 'order' => $order], false), HTMLParserMode::HTML_BODY);
            }

            return $pdf->Output('', Destination::STRING_RETURN);
        } finally {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) {
                if ($file->isDir() && !$file->isLink()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($temp);
        }
    }
}
