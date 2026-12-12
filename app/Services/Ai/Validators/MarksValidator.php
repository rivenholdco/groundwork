<?php

namespace App\Services\Ai\Validators;

use App\Enums\KeyPointStatus;
use App\Exceptions\InvalidAiOutput;
use App\Models\Question;
use App\Services\Ai\LabelledChunks;
use Illuminate\Validation\Rule;

class MarksValidator
{
    public function __construct(
        private readonly SchemaValidator $schema,
        private readonly QuoteValidator $quotes,
    ) {}

    /**
     * Every key point must be marked, and nothing else may be. A claim that the learner is wrong is
     * dropped unless it comes with a real quote, so nobody is marked down by outside knowledge.
     *
     * @param  array<string, mixed>  $output
     * @return array{marks: list<array{key_point_id: string, status: string, comment: string|null}>, misconceptions: list<array{claim: string, correction: string, quote: string, chunk_id: string, page: int|null}>, feedback: string}
     *
     * @throws InvalidAiOutput
     */
    public function validate(array $output, Question $question, LabelledChunks $chunks): array
    {
        $this->schema->check($output, [
            'marks' => ['required', 'array', 'list'],
            'marks.*.key_point' => ['required', 'string'],
            'marks.*.status' => ['required', Rule::enum(KeyPointStatus::class)],
            'marks.*.comment' => ['present', 'nullable', 'string'],
            'misconceptions' => ['present', 'array', 'list'],
            'misconceptions.*.claim' => ['required', 'string'],
            'misconceptions.*.correction' => ['required', 'string'],
            'misconceptions.*.quote' => ['present', 'nullable', 'string'],
            'misconceptions.*.chunk_ref' => ['present', 'nullable', 'string'],
            'feedback' => ['required', 'string', 'max:1500'],
        ]);

        return [
            'marks' => $this->marks($output['marks'], $question),
            'misconceptions' => $this->misconceptions($output['misconceptions'], $chunks),
            'feedback' => $output['feedback'],
        ];
    }

    /**
     * @param  list<array{key_point: string, status: string, comment: string|null}>  $marks
     * @return list<array{key_point_id: string, status: string, comment: string|null}>
     *
     * @throws InvalidAiOutput
     */
    private function marks(array $marks, Question $question): array
    {
        $byKeyPoint = array_column($marks, null, 'key_point');
        $ids = array_column($question->key_points, 'id');
        $unmarked = array_values(array_diff($ids, array_keys($byKeyPoint)));

        if ($unmarked !== []) {
            throw new InvalidAiOutput(['These key points were not marked: '.implode(', ', $unmarked).'.']);
        }

        return array_map(fn (string $id): array => [
            'key_point_id' => $id,
            'status' => $byKeyPoint[$id]['status'],
            'comment' => $byKeyPoint[$id]['comment'],
        ], $ids);
    }

    /**
     * @param  list<array{claim: string, correction: string, quote: string|null, chunk_ref: string|null}>  $misconceptions
     * @return list<array{claim: string, correction: string, quote: string, chunk_id: string, page: int|null}>
     */
    private function misconceptions(array $misconceptions, LabelledChunks $chunks): array
    {
        $grounded = [];

        foreach ($misconceptions as $item) {
            $quote = $this->quotes->locate((string) $item['quote'], (string) $item['chunk_ref'], $chunks);

            if ($quote !== null) {
                $grounded[] = ['claim' => $item['claim'], 'correction' => $item['correction'], ...$quote->toArray()];
            }
        }

        return $grounded;
    }
}
