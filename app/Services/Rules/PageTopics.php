<?php

namespace App\Services\Rules;

use App\Models\Chunk;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The fallback when the AI can't find topics: equal, consecutive parts of the material.
 */
class PageTopics
{
    private const MAX_TOPICS = 8;

    /**
     * @param  Collection<int, Chunk>  $chunks  in reading order
     * @return list<array{title: string, summary: string, chunk_ids: list<string>}>
     */
    public function group(Collection $chunks): array
    {
        // Passages of one page stay together. Pasted text has no pages, so each passage counts as one.
        $units = $chunks->groupBy(fn (Chunk $chunk): int => $chunk->page ?? $chunk->position);
        $size = max(1, (int) ceil($units->count() / self::MAX_TOPICS));

        $topics = [];

        foreach ($units->keys()->chunk($size) as $keys) {
            $group = $chunks->filter(fn (Chunk $chunk): bool => $keys->contains($chunk->page ?? $chunk->position));

            $topics[] = [
                'title' => $this->title($group, count($topics) + 1),
                'summary' => Str::limit((string) Str::of($group->firstOrFail()->content)->squish(), 160),
                'chunk_ids' => array_values($group->map(fn (Chunk $chunk): string => $chunk->id)->all()),
            ];
        }

        return $topics;
    }

    /**
     * @param  Collection<int, Chunk>  $chunks
     */
    private function title(Collection $chunks, int $number): string
    {
        $first = $chunks->min('page');
        $last = $chunks->max('page');

        return match (true) {
            $first === null => __('Part :number', ['number' => $number]),
            $first === $last => __('Page :number', ['number' => $first]),
            default => __('Pages :first–:last', ['first' => $first, 'last' => $last]),
        };
    }
}
