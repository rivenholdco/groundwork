<?php

namespace App\Services\Ai;

/**
 * Text copied from the material itself, with the exact passage it stands in.
 */
readonly class LocatedQuote
{
    public function __construct(public string $quote, public string $chunkId, public ?int $page) {}

    /**
     * @return array{quote: string, chunk_id: string, page: int|null}
     */
    public function toArray(): array
    {
        return ['quote' => $this->quote, 'chunk_id' => $this->chunkId, 'page' => $this->page];
    }
}
