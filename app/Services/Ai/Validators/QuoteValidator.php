<?php

namespace App\Services\Ai\Validators;

use App\Models\Chunk;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\LocatedQuote;
use Normalizer;

/**
 * The heart of the grounding: a quote only counts if its words really stand in the material.
 *
 * Letters and digits must match exactly. Case, spaces, punctuation and line-break hyphens are ignored,
 * because PDFs mangle them. What comes back is the material's own text, never the model's copy of it.
 */
class QuoteValidator
{
    /** Shorter quotes ("the cell") would match almost anywhere and prove nothing. */
    private const MIN_CHARACTERS = 12;

    /**
     * Looks in the passage the model named first, then in the other allowed ones,
     * so the page number is right even when the model mixed up the label.
     */
    public function locate(string $quote, string $label, LabelledChunks $chunks): ?LocatedQuote
    {
        $candidates = $chunks->all()->sortBy(fn (Chunk $chunk, string $key): int => $key === $label ? 0 : 1);

        foreach ($candidates as $chunk) {
            $original = $this->findIn($quote, $chunk->content);

            if ($original !== null) {
                return new LocatedQuote($original, $chunk->id, $chunk->page);
            }
        }

        return null;
    }

    /**
     * The part of the content that says the same as the quote, exactly as the content writes it.
     */
    public function findIn(string $quote, string $content): ?string
    {
        $needle = implode('', array_column($this->characters($quote), 0));

        if (mb_strlen($needle) < self::MIN_CHARACTERS) {
            return null;
        }

        $characters = $this->characters($content);
        $start = mb_strpos(implode('', array_column($characters, 0)), $needle);

        if ($start === false) {
            return null;
        }

        $first = $characters[$start];
        $last = $characters[$start + mb_strlen($needle) - 1];

        return $this->withSigns($content, $first[1], $last[2]);
    }

    /**
     * Also takes the signs touching the quote, since "-5" or "90%" would mean something else without them.
     */
    private function withSigns(string $content, int $start, int $end): string
    {
        preg_match('/[(\[$€£+−-]*$/u', substr($content, 0, $start), $before);
        preg_match('/^[)\]%°.!?]*/u', substr($content, $end), $after);

        return ($before[0] ?? '').substr($content, $start, $end - $start).($after[0] ?? '');
    }

    /**
     * Every letter and digit, lowercased, with the bytes it occupies in the original text.
     *
     * @return list<array{string, int, int}> character, start byte, end byte
     */
    private function characters(string $text): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]/u', $text, $matches, PREG_OFFSET_CAPTURE);
        $characters = [];

        foreach ($matches[0] as [$character, $offset]) {
            // Compatibility form turns PDF ligatures such as "ﬁ" into the letters "fi".
            $plain = mb_strtolower((string) Normalizer::normalize($character, Normalizer::FORM_KC));

            foreach (mb_str_split($plain) as $letter) {
                $characters[] = [$letter, $offset, $offset + strlen($character)];
            }
        }

        return $characters;
    }
}
