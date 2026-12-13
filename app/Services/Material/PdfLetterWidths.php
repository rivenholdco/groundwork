<?php

namespace App\Services\Material;

use Smalot\PdfParser\Font;

/**
 * How wide the letters of one PDF font are, compared to the font size.
 */
class PdfLetterWidths
{
    /** Used for a letter when the PDF does not say its width. */
    private const USUAL = 0.5;

    /** @var array<int, mixed> thousandths of the font size, by letter code */
    private array $widths = [];

    public function __construct(?Font $font)
    {
        $details = $font?->getDetails() ?? [];
        $first = (int) ($details['FirstChar'] ?? 0);

        foreach (array_values($details['Widths'] ?? []) as $index => $width) {
            $this->widths[$first + $index] = $width;
        }
    }

    public function of(string $text): float
    {
        return array_sum(array_map(
            fn (string $letter): float => ($width = $this->find($letter)) === null ? self::USUAL : $width / 1000,
            mb_str_split($text),
        ));
    }

    public function countUnknown(string $text): int
    {
        return count(array_filter(mb_str_split($text), fn (string $letter): bool => $this->find($letter) === null));
    }

    private function find(string $letter): ?float
    {
        $width = $this->widths[ord((string) mb_convert_encoding($letter, 'Windows-1252', 'UTF-8'))] ?? null;

        return $width === null ? null : (float) $width;
    }
}
