<?php

namespace App\Services\Ai;

use App\Models\Chunk;
use Illuminate\Support\Collection;

/**
 * The passages a prompt may use, under short labels (C1, C2...).
 *
 * Models garble long UUIDs, so they only ever see labels. A label that isn't in this set
 * has no passage behind it, which is how invented references are caught.
 */
readonly class LabelledChunks
{
    /** @var Collection<string, Chunk> */
    private Collection $chunks;

    /**
     * @param  Collection<int, Chunk>  $chunks
     */
    public function __construct(Collection $chunks)
    {
        $this->chunks = $chunks->keyBy(fn (Chunk $chunk): string => "C{$chunk->position}");
    }

    /**
     * @return Collection<string, Chunk>
     */
    public function all(): Collection
    {
        return $this->chunks;
    }

    public function find(string $label): ?Chunk
    {
        return $this->chunks->get($label);
    }

    /**
     * One "C1 [Page 3]: text" block per passage. With a character budget, each passage is
     * cut to an equal share, so long documents still fit in one prompt.
     */
    public function toPrompt(?int $characterBudget = null): string
    {
        $limit = $characterBudget === null ? null : intdiv($characterBudget, max(1, $this->chunks->count()));

        return $this->chunks
            ->map(fn (Chunk $chunk, string $label): string => sprintf(
                '%s [%s]: %s',
                $label,
                $chunk->page === null ? 'no page' : "page {$chunk->page}",
                $limit === null ? $chunk->content : mb_substr($chunk->content, 0, $limit),
            ))
            ->implode("\n\n");
    }
}
