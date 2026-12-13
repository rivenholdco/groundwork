<?php

namespace App\Services\Material;

use Smalot\PdfParser\Page;

/**
 * Some PDFs (often exported slides) have no space characters: each word is drawn at its own place, with a small gap.
 * This reads such a page again and turns the gaps into spaces, using the real widths of the letters.
 */
class PdfWordGaps
{
    /** More letters per word than this, on average, and the page is read again. */
    private const LETTERS_PER_WORD = 7;

    /** A word of this many letters is probably a few words glued together. */
    private const LONG_WORD = 18;

    /** The second reading must find at least this many times the words of the first one. */
    private const MORE_WORDS = 1.1;

    /** Without the widths of more letters than this, the gaps would be guesses. */
    private const UNKNOWN_LETTERS = 0.1;

    /** A gap this wide, compared to the font size, is a space. Most fonts draw a space of 0.2 to 0.3. */
    private const SPACE = 0.12;

    /** Text that moves up or down by this much, compared to the font size, is on another line. */
    private const LINE = 0.5;

    public function repair(Page $page, string $text): string
    {
        if (! $this->looksGlued($text)) {
            return $text;
        }

        $repaired = $this->readByPosition($page);

        // Only the spaces may change. If one letter is different, the first reading is safer.
        $isBetter = $this->letters($repaired) === $this->letters($text)
            && $this->countWords($repaired) >= $this->countWords($text) * self::MORE_WORDS;

        return $isBetter ? $repaired : $text;
    }

    private function looksGlued(string $text): bool
    {
        return mb_strlen($this->letters($text)) > $this->countWords($text) * self::LETTERS_PER_WORD
            || preg_match('/\p{L}{'.self::LONG_WORD.'}/u', $text) === 1;
    }

    private function letters(string $text): string
    {
        return (string) preg_replace('/\s+/u', '', $text);
    }

    private function countWords(string $text): int
    {
        return (int) preg_match_all('/\S+/u', $text);
    }

    /**
     * @return string the text of the page, or nothing if the PDF does not say how wide its letters are
     */
    private function readByPosition(Page $page): string
    {
        $fonts = [];
        $text = '';
        $end = null;
        $line = null;
        $unknown = 0;

        foreach ($page->getDataTm() as [$matrix, $piece, $fontId, $fontSize]) {
            $size = abs((float) $fontSize * (float) $matrix[3]) ?: 1.0;
            $start = (float) $matrix[4];
            $height = (float) $matrix[5];

            if ($line !== null && abs($height - $line) > $size * self::LINE) {
                $text .= "\n";
            } elseif ($end !== null && abs($start - $end) > $size * self::SPACE) {
                $text .= ' ';
            }

            $font = $fonts[$fontId] ??= new PdfLetterWidths($page->getFont($fontId));
            $unknown += $font->countUnknown($piece);

            $text .= $piece;
            $end = $start + $font->of($piece) * $size;
            $line = $height;
        }

        return $unknown > mb_strlen($text) * self::UNKNOWN_LETTERS ? '' : $text;
    }
}
