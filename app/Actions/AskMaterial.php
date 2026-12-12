<?php

namespace App\Actions;

use App\Enums\CoverageDecision;
use App\Enums\Locale;
use App\Exceptions\AiUnavailable;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\TutorQuestion;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiResult;
use App\Services\Ai\JsonSchema;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\PromptLoader;
use App\Services\Ai\Validators\AnswerValidator;
use App\Services\Retrieval\PassageFinder;
use Illuminate\Support\Collection;

/**
 * Answers a learner's question from their material, or says honestly that it isn't in there.
 */
class AskMaterial
{
    private const FALLBACK_PASSAGES = 3;

    public function __construct(
        private readonly PassageFinder $finder,
        private readonly AiClient $ai,
        private readonly PromptLoader $prompts,
        private readonly AnswerValidator $validator,
    ) {}

    /**
     * @throws AiUnavailable when the material could not be searched at all
     */
    public function handle(Material $material, User $user, string $question, Locale $locale): TutorQuestion
    {
        $found = $this->finder->find($material, $question);

        if ($found->chunks->isEmpty()) {
            // Keywords can't match a question in another language, so this does not prove it isn't covered.
            throw new AiUnavailable('No embeddings, and no passage shares a word with the question.');
        }

        $outcome = $found->mayBeCovered
            ? $this->answer($material, $question, $found->chunks, $locale)
            : ['covered' => false, 'answer' => null, 'quotes' => [], 'decided_by' => CoverageDecision::Retrieval];

        return $material->tutorQuestions()->create([...$outcome, 'user_id' => $user->id, 'question' => $question]);
    }

    /**
     * @param  Collection<int, Chunk>  $chunks
     * @return array<string, mixed>
     */
    private function answer(Material $material, string $question, Collection $chunks, Locale $locale): array
    {
        try {
            $result = $this->askAi($material, $question, new LabelledChunks($chunks), $locale);

            return [...$result->output, 'decided_by' => CoverageDecision::Ai, 'ai_run_id' => $result->runId];
        } catch (AiUnavailable $e) {
            report($e);

            return [
                'covered' => true,
                'answer' => null,
                'quotes' => $this->asQuotes($chunks->take(self::FALLBACK_PASSAGES)),
                'decided_by' => CoverageDecision::Retrieval,
            ];
        }
    }

    /**
     * @return AiResult<array{covered: bool, answer: string|null, quotes: list<array{quote: string, chunk_id: string, page: int|null}>}>
     *
     * @throws AiUnavailable
     */
    private function askAi(Material $material, string $question, LabelledChunks $chunks, Locale $locale): AiResult
    {
        $prompt = $this->prompts->load('ask_material', 'v1', [
            'language' => $locale->languageName(),
            'passages' => $chunks->toPrompt(),
            'question' => $question,
        ]);

        $schema = JsonSchema::object([
            'covered' => JsonSchema::boolean(),
            'answer' => JsonSchema::nullableString(),
            'quotes' => JsonSchema::listOf(JsonSchema::object([
                'quote' => JsonSchema::string(),
                'chunk_ref' => JsonSchema::string(),
            ])),
        ]);

        return $this->ai->structured(
            $material,
            $prompt,
            $schema,
            fn (array $output): array => $this->validator->validate($output, $chunks),
        );
    }

    /**
     * Without an AI answer, the best passages are shown in full.
     *
     * @param  Collection<int, Chunk>  $chunks
     * @return list<array{quote: string, chunk_id: string, page: int|null}>
     */
    private function asQuotes(Collection $chunks): array
    {
        return array_values($chunks->map(fn (Chunk $chunk): array => [
            'quote' => $chunk->content,
            'chunk_id' => $chunk->id,
            'page' => $chunk->page,
        ])->all());
    }
}
