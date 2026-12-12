<?php

namespace App\Services\Ai\Providers;

use App\Exceptions\ProviderFailed;

interface LlmProvider
{
    public function name(): string;

    public function model(): string;

    /**
     * Asks for one JSON object that follows the schema.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     *
     * @throws ProviderFailed
     */
    public function complete(string $prompt, array $schema): array;
}
