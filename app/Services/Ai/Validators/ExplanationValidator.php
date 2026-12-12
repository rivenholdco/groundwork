<?php

namespace App\Services\Ai\Validators;

use App\Exceptions\InvalidAiOutput;
use App\Services\Ai\LabelledChunks;

class ExplanationValidator
{
    public function __construct(
        private readonly SchemaValidator $schema,
        private readonly QuoteValidator $quotes,
    ) {}

    /**
     * An explanation without a real line from the material behind it is never shown.
     *
     * @param  array<string, mixed>  $output
     * @return array{explanation: string, quote: string, chunk_id: string, page: int|null}
     *
     * @throws InvalidAiOutput
     */
    public function validate(array $output, LabelledChunks $chunks): array
    {
        $this->schema->check($output, [
            'explanation' => ['required', 'string', 'max:1200'],
            'quote' => ['required', 'string'],
            'chunk_ref' => ['required', 'string'],
        ]);

        $quote = $this->quotes->locate($output['quote'], $output['chunk_ref'], $chunks)
            ?? throw new InvalidAiOutput(['The quote is not in the passages word for word.']);

        return ['explanation' => $output['explanation'], ...$quote->toArray()];
    }
}
