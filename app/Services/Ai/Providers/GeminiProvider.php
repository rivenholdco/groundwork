<?php

namespace App\Services\Ai\Providers;

class GeminiProvider implements LlmProvider
{
    use SendsJsonRequests;

    public function __construct(private readonly string $key, private readonly string $model) {}

    public function name(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function complete(string $prompt, array $schema): array
    {
        $response = $this->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent",
            ['x-goog-api-key' => $this->key],
            [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => $schema,
                    'thinkingConfig' => ['thinkingLevel' => 'low'],
                ],
            ],
        );

        return $this->decode(implode('', (array) data_get($response, 'candidates.0.content.parts.*.text')));
    }
}
