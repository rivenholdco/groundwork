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
        return self::build('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>', array_map(
            function (string $text): string {
                $lines = array_map(
                    fn (string $line): string => self::string($line).' Tj T*',
                    explode("\n", wordwrap($text, 80)),
                );

                return "BT /F1 12 Tf 14 TL 50 780 Td\n".implode("\n", $lines)."\nET";
            },
            $pages,
        ));
    }

    /**
     * One page like an exported slide: no spaces, every word is drawn at its own place.
     */
    public static function makeSlide(string $text, bool $withWidths = true): string
    {
        // Every letter of Courier is 0.6 times the font size.
        $widths = $withWidths ? '/FirstChar 32 /LastChar 126 /Widths ['.implode(' ', array_fill(0, 95, 600)).']' : '';
        $words = [];

        foreach (explode("\n", wordwrap($text, 60)) as $row => $line) {
            $x = 50.0;
            foreach (explode(' ', $line) as $word) {
                $words[] = sprintf('BT /F1 12 Tf 1 0 0 1 %.2F %d Tm %s Tj ET', $x, 780 - $row * 16, self::string($word));
                $x += strlen($word) * 7.2 + 3.6;
            }
        }

        return self::build(
            "<< /Type /Font /Subtype /TrueType /BaseFont /Courier /Encoding /WinAnsiEncoding {$widths} >>",
            [implode("\n", $words)],
        );
    }

    private static function string(string $text): string
    {
        return '('.addcslashes($text, '()\\').')';
    }

    /**
     * @param  list<string>  $streams  the drawing commands of each page
     */
    private static function build(string $font, array $streams): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => $font,
        ];
        $kids = [];

        foreach ($streams as $stream) {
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
