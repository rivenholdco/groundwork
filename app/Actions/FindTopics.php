<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\MaterialStatus;
use App\Enums\TopicSource;
use App\Exceptions\AiUnavailable;
use App\Models\Material;
use App\Services\Ai\AiClient;
use App\Services\Ai\JsonSchema;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\PromptLoader;
use App\Services\Ai\Validators\TopicsValidator;
use App\Services\Rules\PageTopics;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Splits a material into topics. If the AI can't, it falls back to topics by page, so practice always works.
 */
class FindTopics
{
    /** About 5,000 tokens: room for the prompt and the answer within Groq's free limit of 8,000 per minute. */
    private const PROMPT_CHARACTERS = 20_000;

    public function __construct(
        private readonly AiClient $ai,
        private readonly PromptLoader $prompts,
        private readonly TopicsValidator $validator,
        private readonly PageTopics $pageTopics,
    ) {}

    public function handle(Material $material, Locale $locale): void
    {
        // Two open tabs must not create the topics twice: the second waits, then finds them done.
        Cache::lock("find-topics:{$material->id}", 100)->block(90, function () use ($material, $locale): void {
            if ($material->refresh()->status === MaterialStatus::FindingTopics) {
                $this->createTopics($material, $locale);
            }
        });
    }

    private function createTopics(Material $material, Locale $locale): void
    {
        $chunks = $material->chunks()->get();

        try {
            $topics = $this->askAi($material, new LabelledChunks($chunks), $locale);
            $source = TopicSource::Ai;
        } catch (AiUnavailable $e) {
            report($e);
            $topics = $this->pageTopics->group($chunks);
            $source = TopicSource::PagesFallback;
        }

        DB::transaction(function () use ($material, $topics, $source): void {
            foreach ($topics as $index => $topic) {
                $material->topics()->create([
                    'position' => $index + 1,
                    'title' => $topic['title'],
                    'summary' => $topic['summary'],
                    'source' => $source,
                ])->chunks()->attach($topic['chunk_ids']);
            }

            $material->update(['status' => MaterialStatus::Ready]);
        });
    }

    /**
     * @return list<array{title: string, summary: string, chunk_ids: list<string>}>
     *
     * @throws AiUnavailable
     */
    private function askAi(Material $material, LabelledChunks $chunks, Locale $locale): array
    {
        $prompt = $this->prompts->load('find_topics', 'v1', [
            'language' => $locale->languageName(),
            'passages' => $chunks->toPrompt(self::PROMPT_CHARACTERS),
        ]);

        $schema = JsonSchema::object([
            'topics' => JsonSchema::listOf(JsonSchema::object([
                'title' => JsonSchema::string(),
                'summary' => JsonSchema::string(),
                'chunk_refs' => JsonSchema::listOf(JsonSchema::string()),
            ])),
        ]);

        return $this->ai->structured(
            $material,
            $prompt,
            $schema,
            fn (array $output): array => $this->validator->validate($output, $chunks),
        )->output;
    }
}
