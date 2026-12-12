<?php

namespace App\Services\Retrieval;

use App\Exceptions\ProviderFailed;
use App\Models\Chunk;
use App\Models\Material;
use App\Services\Ai\Providers\GeminiEmbedder;
use App\Services\Rules\CosineSimilarity;
use App\Services\Rules\CoverageGate;
use Illuminate\Support\Collection;

/**
 * Finds the passages of one material that best match a question.
 *
 * Passages get their vectors the first time somebody asks, not at upload. That saves the free quota
 * for learners who never ask, and a failed try simply repeats with the next question.
 */
class PassageFinder
{
    private const MAX_PASSAGES = 6;

    public function __construct(
        private readonly GeminiEmbedder $embedder,
        private readonly KeywordSearch $keywords,
        private readonly CosineSimilarity $similarity,
        private readonly CoverageGate $gate,
    ) {}

    public function find(Material $material, string $question): FoundPassages
    {
        $chunks = $material->chunks()->get();

        try {
            $questionVector = $this->embed($question, $chunks);
        } catch (ProviderFailed $e) {
            report($e);
            $questionVector = null;
        }

        // A long material needs more than one round of vectors. Until it's complete, keywords see all of it.
        return $questionVector === null || $chunks->contains(fn (Chunk $chunk): bool => $chunk->embedding === null)
            ? new FoundPassages($this->keywords->search($question, $chunks, self::MAX_PASSAGES), mayBeCovered: true)
            : $this->byMeaning($questionVector, $chunks);
    }

    /**
     * Embeds the question together with passages that have no vector yet, in one request.
     *
     * @param  Collection<int, Chunk>  $chunks
     * @return list<float> the question's vector
     *
     * @throws ProviderFailed
     */
    private function embed(string $question, Collection $chunks): array
    {
        $missing = $chunks
            ->filter(fn (Chunk $chunk): bool => $chunk->embedding === null)
            ->take(GeminiEmbedder::MAX_TEXTS - 1)
            ->values();

        $vectors = $this->embedder->embed([$question, ...array_values($missing->pluck('content')->all())]);

        if ($missing->isNotEmpty()) {
            $missing->each(function (Chunk $chunk, int $index) use ($vectors): void {
                $chunk->embedding = $vectors[$index + 1];
            });

            Chunk::query()->upsert($missing->map(fn (Chunk $chunk): array => $chunk->getAttributes())->all(), 'id', ['embedding']);
        }

        return $vectors[0];
    }

    /**
     * @param  list<float>  $questionVector
     * @param  Collection<int, Chunk>  $chunks
     */
    private function byMeaning(array $questionVector, Collection $chunks): FoundPassages
    {
        $scores = $chunks
            ->map(fn (Chunk $chunk): float => $this->similarity->between($questionVector, $chunk->embedding ?? []))
            ->sortDesc();

        return new FoundPassages(
            $scores->take(self::MAX_PASSAGES)->map(fn (float $score, int $index): Chunk => $chunks[$index])->values(),
            $this->gate->mayBeCovered((float) $scores->first()),
        );
    }
}
