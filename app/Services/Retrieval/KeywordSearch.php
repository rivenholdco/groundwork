<?php

namespace App\Services\Retrieval;

use App\Models\Chunk;
use Illuminate\Support\Collection;

/**
 * The fallback when embeddings are unavailable. Rare words count more than common ones,
 * so it needs no stop word list and works in any language.
 */
class KeywordSearch
{
    /**
     * @param  Collection<int, Chunk>  $chunks
     * @return Collection<int, Chunk> best match first, only passages that share a word with the question
     */
    public function search(string $question, Collection $chunks, int $limit): Collection
    {
        $wordsByChunk = $chunks->mapWithKeys(fn (Chunk $chunk): array => [$chunk->id => $this->words($chunk->content)]);

        $weights = collect($this->words($question))
            ->map(fn (bool $asked, string|int $word): int => $wordsByChunk->filter(fn (array $words): bool => isset($words[$word]))->count())
            ->filter()
            ->map(fn (int $chunksWithWord): float => log(1 + $chunks->count() / $chunksWithWord));

        $score = fn (Chunk $chunk): float => $weights->intersectByKeys($wordsByChunk[$chunk->id])->sum();

        return $chunks->filter(fn (Chunk $chunk): bool => $score($chunk) > 0)->sortByDesc($score)->take($limit)->values();
    }

    /**
     * @return array<array-key, true> every distinct word as a key
     */
    private function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        return array_fill_keys($matches[0], true);
    }
}
