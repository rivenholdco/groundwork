<?php

namespace App\Services\Ai;

use App\Exceptions\AiUnavailable;
use App\Exceptions\InvalidAiOutput;
use App\Exceptions\ProviderFailed;
use App\Models\AiRun;
use App\Models\Material;
use App\Services\Ai\Providers\LlmProvider;
use Closure;

/**
 * The only way the app talks to a language model.
 *
 * Providers are tried in order until one answers. The answer must pass the caller's validator;
 * if it doesn't, the model gets one retry with the list of errors. Every call is logged in ai_runs,
 * and a valid answer to the same prompt for the same material is reused.
 */
class AiClient
{
    private const MAX_ATTEMPTS = 2;

    /**
     * @param  list<LlmProvider>  $providers  in order of preference
     */
    public function __construct(private readonly array $providers) {}

    /**
     * @template TOutput
     *
     * @param  array<string, mixed>  $schema
     * @param  Closure(array<string, mixed>): TOutput  $validate  returns the clean output, or throws InvalidAiOutput
     * @return AiResult<TOutput>
     *
     * @throws AiUnavailable
     */
    public function structured(Material $material, Prompt $prompt, array $schema, Closure $validate): AiResult
    {
        $hash = hash('sha256', $prompt->text.json_encode($schema));
        $cached = AiRun::query()->where(['material_id' => $material->id, 'input_hash' => $hash, 'valid' => true])->first();

        if ($cached !== null) {
            return new AiResult($validate((array) $cached->output), $cached->id);
        }

        $attempt = $prompt;

        for ($i = 0; $i < self::MAX_ATTEMPTS; $i++) {
            $run = $this->ask($material, $attempt, $schema, $hash);

            try {
                $output = $validate((array) $run->output);
            } catch (InvalidAiOutput $e) {
                $run->fill(['valid' => false, 'errors' => $e->errors])->save();
                $attempt = $prompt->withErrors($e->errors);

                continue;
            }

            $run->fill(['valid' => true])->save();

            return new AiResult($output, $run->id);
        }

        throw new AiUnavailable("No valid answer for [{$prompt->name}].");
    }

    /**
     * Asks each provider in turn and returns the first answer as an unsaved run.
     *
     * @param  array<string, mixed>  $schema
     *
     * @throws AiUnavailable
     */
    private function ask(Material $material, Prompt $prompt, array $schema, string $hash): AiRun
    {
        foreach ($this->providers as $provider) {
            $startedAt = hrtime(true);
            $run = new AiRun([
                'material_id' => $material->id,
                'prompt_name' => $prompt->name,
                'prompt_version' => $prompt->version,
                'provider' => $provider->name(),
                'model' => $provider->model(),
                'input_hash' => $hash,
            ]);

            try {
                return $run->fill([
                    'output' => $provider->complete($prompt->text, $schema),
                    'latency_ms' => $this->millisecondsSince($startedAt),
                ]);
            } catch (ProviderFailed $e) {
                $run->fill([
                    'valid' => false,
                    'errors' => [$e->getMessage()],
                    'latency_ms' => $this->millisecondsSince($startedAt),
                ])->save();
            }
        }

        throw new AiUnavailable("No AI provider answered [{$prompt->name}].");
    }

    private function millisecondsSince(int $startedAt): int
    {
        return intdiv(hrtime(true) - $startedAt, 1_000_000);
    }
}
