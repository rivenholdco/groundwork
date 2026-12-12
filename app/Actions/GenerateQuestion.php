<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\QuestionType;
use App\Exceptions\AiUnavailable;
use App\Models\Question;
use App\Models\Topic;
use App\Services\Ai\AiClient;
use App\Services\Ai\JsonSchema;
use App\Services\Ai\LabelledChunks;
use App\Services\Ai\PromptLoader;
use App\Services\Ai\Validators\QuestionValidator;

/**
 * Gives the learner a question on a topic: one they haven't answered yet, or a new one from the AI.
 */
class GenerateQuestion
{
    /** Keeps the prompt within Groq's free limit of 8,000 tokens per minute. */
    private const PROMPT_CHARACTERS = 14_000;

    private const EARLIER_QUESTIONS = 8;

    public function __construct(
        private readonly AiClient $ai,
        private readonly PromptLoader $prompts,
        private readonly QuestionValidator $validator,
    ) {}

    /**
     * @throws AiUnavailable
     */
    public function handle(Topic $topic, Locale $locale): Question
    {
        return $topic->questions()->where('locale', $locale)->doesntHave('attempts')->first()
            ?? $this->write($topic, $locale);
    }

    /**
     * @throws AiUnavailable
     */
    private function write(Topic $topic, Locale $locale): Question
    {
        $type = $this->leastAskedType($topic);
        $chunks = new LabelledChunks($topic->chunks);

        $prompt = $this->prompts->load('generate_question', 'v1', [
            'topic' => $topic->title,
            'type' => $type->value,
            'difficulty' => $topic->difficulty,
            'language' => $locale->languageName(),
            'earlier_questions' => $this->earlierQuestions($topic),
            'passages' => $chunks->toPrompt(self::PROMPT_CHARACTERS),
        ]);

        $schema = JsonSchema::object([
            'prompt' => JsonSchema::string(),
            'flawed_statement' => JsonSchema::nullableString(),
            'key_points' => JsonSchema::listOf(JsonSchema::object([
                'text' => JsonSchema::string(),
                'quote' => JsonSchema::string(),
                'chunk_ref' => JsonSchema::string(),
            ])),
        ]);

        $result = $this->ai->structured(
            $topic->material,
            $prompt,
            $schema,
            fn (array $output): array => $this->validator->validate($output, $type, $chunks),
        );

        return $topic->questions()->create([
            ...$result->output,
            'locale' => $locale,
            'type' => $type,
            'difficulty' => $topic->difficulty,
            'ai_run_id' => $result->runId,
        ]);
    }

    /**
     * Cycles through the four types, so a learner never gets only one kind of question.
     */
    private function leastAskedType(Topic $topic): QuestionType
    {
        $asked = $topic->questions()->get(['id', 'type'])->countBy(fn (Question $question): string => $question->type->value);

        return collect(QuestionType::cases())
            ->sortBy(fn (QuestionType $type): int => $asked->get($type->value, 0))
            ->firstOrFail();
    }

    private function earlierQuestions(Topic $topic): string
    {
        $earlier = $topic->questions()->latest('id')->limit(self::EARLIER_QUESTIONS)->pluck('prompt');

        return $earlier->isEmpty() ? '(none)' : $earlier->map(fn (string $prompt): string => "- {$prompt}")->implode("\n");
    }
}
