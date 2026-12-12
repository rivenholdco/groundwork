<?php

namespace App\Services\Rules;

/**
 * Splits material into passages of about 1,000 characters.
 *
 * A passage never crosses a page, so every quote taken from it has one exact page number.
 * It breaks at paragraphs first, then sentences, then words.
 */
class Chunker
{
    private const TARGET_LENGTH = 1000;

    /** A leftover this short joins the passage before it rather than standing alone. */
    private const SHORT_LENGTH = 200;

    /**
     * @param  array<int, string>  $pages  text keyed by page number
     * @return list<array{page: int, content: string}>
     */
    public function chunkPages(array $pages): array
    {
        $chunks = [];

        foreach ($pages as $page => $text) {
            foreach ($this->chunkText($text) as $content) {
                $chunks[] = ['page' => $page, 'content' => $content];
            }
        }

        return $chunks;
    }

    /**
     * @return list<string>
     */
    public function chunkText(string $text): array
    {
        $chunks = [];
        $current = '';

        foreach ($this->pieces($text) as [$separator, $piece]) {
            if ($current !== '' && mb_strlen($current.$separator.$piece) > self::TARGET_LENGTH) {
                $chunks[] = $current;
                $current = '';
            }

            $current = $current === '' ? $piece : $current.$separator.$piece;
        }

        if ($current === '') {
            return $chunks;
        }

        if ($chunks !== [] && mb_strlen($current) < self::SHORT_LENGTH) {
            $chunks[count($chunks) - 1] .= "\n".$current;

            return $chunks;
        }

        return [...$chunks, $current];
    }

    /**
     * The smallest natural units that fit the target, each with the separator that came before it.
     *
     * @return list<array{string, string}>
     */
    private function pieces(string $text): array
    {
        $pieces = [];

        foreach ($this->split('/\n{2,}/u', $text) as $paragraph) {
            $separator = "\n\n";

            foreach ($this->fit($paragraph, '/(?<=[.!?])\s+/u') as $sentence) {
                foreach ($this->fit($sentence, '/\s+/u') as $part) {
                    foreach (mb_str_split($part, self::TARGET_LENGTH) as $fragment) {
                        $pieces[] = [$separator, $fragment];
                        $separator = ' ';
                    }
                }
            }
        }

        return $pieces;
    }

    /**
     * Keeps text that already fits whole, and splits it by the pattern otherwise.
     *
     * @return list<string>
     */
    private function fit(string $text, string $pattern): array
    {
        return mb_strlen($text) <= self::TARGET_LENGTH ? [$text] : $this->split($pattern, $text);
    }

    /**
     * @return list<string>
     */
    private function split(string $pattern, string $text): array
    {
        return preg_split($pattern, trim($text), flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
