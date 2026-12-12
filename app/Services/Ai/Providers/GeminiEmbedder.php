<?php

namespace App\Services\Ai\Providers;

use App\Exceptions\ProviderFailed;

/**
 * Turns texts into vectors, so passages can be found by meaning, even in another language than the question.
 */
class GeminiEmbedder
{
    use SendsJsonRequests;

    /** The free tier allows 100 texts per minute, and counts every text in a batch. */
    public const MAX_TEXTS = 100;

    private const DIMENSIONS = 768;

    public function __construct(private readonly string $key, private readonly string $model) {}

    private function name(): string
    {
        return 'gemini embeddings';
    }

    /**
     * @param  list<string>  $texts  at most MAX_TEXTS
     * @return list<list<float>> one vector per text, in the same order
     *
     * @throws ProviderFailed
     */
    public function embed(array $texts): array
    {
        $response = $this->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:batchEmbedContents",
            ['x-goog-api-key' => $this->key],
            ['requests' => array_map(fn (string $text): array => [
                'model' => "models/{$this->model}",
                'content' => ['parts' => [['text' => $text]]],
                'outputDimensionality' => self::DIMENSIONS,
            ], $texts)],
        );

        $vectors = array_column((array) data_get($response, 'embeddings'), 'values');

        return count($vectors) === count($texts)
            ? $vectors
            : throw new ProviderFailed("{$this->name()} returned the wrong number of vectors.");
    }
}
