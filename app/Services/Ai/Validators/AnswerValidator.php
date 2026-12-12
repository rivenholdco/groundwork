<?php

namespace App\Services\Ai\Validators;

use App\Exceptions\InvalidAiOutput;
use App\Services\Ai\LabelledChunks;

class AnswerValidator
{
    public function __construct(
        private readonly SchemaValidator $schema,
        private readonly QuoteValidator $quotes,
    ) {}

    /**
     * An answer needs at least one real quote behind it. Without one it is never shown.
     *
     * @param  array<string, mixed>  $output
     * @return array{covered: bool, answer: string|null, quotes: list<array{quote: string, chunk_id: string, page: int|null}>}
     *
     * @throws InvalidAiOutput
     */
    public function validate(array $output, LabelledChunks $chunks): array
    {
        $this->schema->check($output, [
            'covered' => ['required', 'boolean'],
            'answer' => ['required_if_accepted:covered', 'nullable', 'string', 'max:2500'],
            'quotes' => ['present', 'array', 'list'],
            'quotes.*.quote' => ['required', 'string'],
            'quotes.*.chunk_ref' => ['required', 'string'],
        ]);

        if (! $output['covered']) {
            return ['covered' => false, 'answer' => null, 'quotes' => []];
        }

        $grounded = [];

        foreach ($output['quotes'] as $item) {
            $quote = $this->quotes->locate($item['quote'], $item['chunk_ref'], $chunks)?->toArray();

            if ($quote !== null && ! in_array($quote, $grounded, true)) {
                $grounded[] = $quote;
            }
        }

        if ($grounded === []) {
            throw new InvalidAiOutput(['None of the quotes is in the passages word for word. If no passage answers the question, set covered to false.']);
        }

        return ['covered' => true, 'answer' => $output['answer'], 'quotes' => $grounded];
    }
}
