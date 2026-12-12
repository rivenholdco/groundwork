<?php

namespace App\Services\Material;

/**
 * Makes extracted or pasted text safe to store and pleasant to read, without changing its words.
 */
class TextCleaner
{
    public function clean(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return trim((string) preg_replace(
            [
                '/[\x{AD}\x{200B}\x{FEFF}]|[^\P{Cc}\n\t]/u', // invisible and control characters (PostgreSQL rejects null bytes)
                '/[^\S\n]+/u',       // runs of spaces and tabs
                '/ ?\n ?/',          // spaces around line breaks
                '/\n{3,}/',          // more than one blank line
            ],
            ['', ' ', "\n", "\n\n"],
            $text,
        ));
    }
}
