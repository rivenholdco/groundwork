<?php

namespace Tests\Support;

/**
 * Builds small, valid PDFs in memory, so tests need no binary fixtures.
 */
class PdfFactory
{
    /**
     * @param  list<string>  $pages  plain text of each page
     */
    public static function make(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];

        foreach ($pages as $text) {
            $lines = array_map(
                fn (string $line): string => '('.addcslashes($line, '()\\').') Tj T*',
                explode("\n", wordwrap($text, 80)),
            );
            $stream = "BT /F1 12 Tf 14 TL 50 780 Td\n".implode("\n", $lines)."\nET";
            $page = count($objects) + 1;
            $kids[] = "{$page} 0 R";
            $objects[$page] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842]'
                .' /Resources << /Font << /F1 3 0 R >> >> /Contents '.($page + 1).' 0 R >>';
            $objects[$page + 1] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $size = count($objects) + 1;
        $xref = strlen($pdf);
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
