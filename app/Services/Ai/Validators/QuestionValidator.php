<?php

namespace App\Services\Ai\Validators;

use App\Enums\QuestionType;
use App\Exceptions\InvalidAiOutput;
use App\Services\Ai\LabelledChunks;

class QuestionValidator
{
    private const MIN_KEY_POINTS = 2;

    private const MAX_KEY_POINTS = 4;

    public function __construct(
        private readonly SchemaValidator $schema,
        private readonly QuoteValidator $quotes,
    ) {}

    /**
     * Drops every key point whose quote isn't in the material. A question needs at least two left.
     *
     * @param  array<string, mixed>  $output
     * @return array{prompt: string, flawed_statement: string|null, key_points: list<array{id: string, text: string, quote: string, chunk_id: string, page: int|null}>}
     *
     * @throws InvalidAiOutput
     */
    public function validate(array $output, QuestionType $type, LabelledChunks $chunks): array
    {
        $this->schema->check($output, [
            'prompt' => ['required', 'string', 'max:800'],
            'flawed_statement' => [$type === QuestionType::SpotMistake ? 'required' : 'nullable', 'string', 'max:500'],
            'key_points' => ['required', 'array', 'list'],
            'key_points.*.text' => ['required', 'string', 'max:400'],
            'key_points.*.quote' => ['required', 'string'],
            'key_points.*.chunk_ref' => ['required', 'string'],
        ]);

        $keyPoints = [];
        $errors = [];

        foreach ($output['key_points'] as $point) {
            $quote = $this->quotes->locate($point['quote'], $point['chunk_ref'], $chunks);

            if ($quote === null) {
                $errors[] = "This quote is not in the material word for word: \"{$point['quote']}\".";

                continue;
            }

            $keyPoints[] = ['id' => 'K'.(count($keyPoints) + 1), 'text' => $point['text'], ...$quote->toArray()];
        }

        if (count($keyPoints) < self::MIN_KEY_POINTS) {
            throw new InvalidAiOutput([...$errors, 'Give at least '.self::MIN_KEY_POINTS.' key points, each with an exact quote.']);
        }

        return [
            'prompt' => $output['prompt'],
            'flawed_statement' => $type === QuestionType::SpotMistake ? $output['flawed_statement'] : null,
            'key_points' => array_slice($keyPoints, 0, self::MAX_KEY_POINTS),
        ];
    }
}
