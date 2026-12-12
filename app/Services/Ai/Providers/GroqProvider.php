<?php

namespace App\Services\Ai\Providers;

class GroqProvider implements LlmProvider
{
    use SendsJsonRequests;

    public function __construct(private readonly string $key, private readonly string $model) {}

    public function name(): string
    {
        return 'groq';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function complete(string $prompt, array $schema): array
    {
        $response = $this->post(
            'https://api.groq.com/openai/v1/chat/completions',
            ['Authorization' => "Bearer {$this->key}"],
            [
                'model' => $this->model,
                'reasoning_effort' => 'low',
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => ['name' => 'answer', 'strict' => true, 'schema' => $schema],
                ],
            ],
        );

        return $this->decode((string) data_get($response, 'choices.0.message.content'));
    }
}
